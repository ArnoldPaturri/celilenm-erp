<?php

namespace Webkul\Peru\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Webkul\Peru\Filament\Clusters\Peru;
use Webkul\Peru\Models\CompanyProfile;
use Webkul\Peru\Models\ComprobanteCompra;
use Webkul\Peru\Services\ComprobanteLectorService;

class SubirComprobante extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static ?string $navigationLabel = 'Subir comprobante de compra';

    protected static ?string $title = 'Subir comprobante de compra';

    protected static ?string $cluster = Peru::class;

    protected static ?int $navigationSort = 15;

    protected string $view = 'peru::filament.pages.subir-comprobante';

    /** @var array<string, mixed> */
    public array $data = [];

    /** @var array<int, string> Rutas (disco public) de imágenes pegadas desde el portapapeles. */
    public array $pegados = [];

    public function mount(): void
    {
        $this->form->fill([]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Foto, PDF o XML del comprobante')
                    ->description('Sube la foto o el archivo de la factura o boleta. Se guarda aunque la lectura automática falle.')
                    ->schema([
                        FileUpload::make('archivos')
                            ->label('Archivos')
                            ->multiple()
                            ->disk('public')
                            ->directory('peru/comprobantes/compras')
                            ->preserveFilenames()
                            ->acceptedFileTypes(['image/*', 'application/pdf', 'text/xml', 'application/xml', '.xml'])
                            ->maxSize(10240)
                            ->helperText('También puedes pegar una imagen con Ctrl+V, sin descargarla.'),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('subir')
                ->label('Guardar y leer')
                ->icon('heroicon-o-sparkles')
                ->color('primary')
                ->action('subir'),
        ];
    }

    /**
     * Guarda una imagen pegada desde el portapapeles (data URL) para procesarla junto con los archivos elegidos.
     */
    public function agregarPegado(string $dataUrl): void
    {
        if (! preg_match('#^data:(image/(?:png|jpeg|webp|gif));base64,#', $dataUrl, $m)) {
            Notification::make()->title('Eso no es una imagen')->body('Pega una captura o imagen válida.')->danger()->send();

            return;
        }

        $binario = base64_decode(substr($dataUrl, strpos($dataUrl, ',') + 1), true);
        if ($binario === false || $binario === '' || strlen($binario) > 10 * 1024 * 1024) {
            Notification::make()->title('Imagen no válida o demasiado grande')->danger()->send();

            return;
        }

        $extensiones = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        $ruta = 'peru/comprobantes/pegados/'.now()->format('YmdHis').'-'.uniqid().'.'.$extensiones[$m[1]];
        Storage::disk('public')->put($ruta, $binario);

        $mimeReal = Storage::disk('public')->mimeType($ruta);
        if (! $mimeReal || ! str_starts_with($mimeReal, 'image/')) {
            Storage::disk('public')->delete($ruta);
            Notification::make()->title('Eso no es una imagen válida')->danger()->send();

            return;
        }

        $this->pegados[] = $ruta;
    }

    public function quitarPegado(int $indice): void
    {
        $ruta = $this->pegados[$indice] ?? null;
        if ($ruta) {
            Storage::disk('public')->delete($ruta);
            array_splice($this->pegados, $indice, 1);
        }
    }

    public function subir(): void
    {
        $originales = array_merge((array) ($this->form->getState()['archivos'] ?? []), $this->pegados);
        $archivos = $this->sinDuplicados($originales);

        if (! $archivos && $originales) {
            Notification::make()->title('Esta imagen ya estaba registrada')->body('Ya tienes este comprobante pendiente de revisión, así que no se duplicó.')->warning()->persistent()->send();
            $this->redirect(RevisarComprobante::getUrl(panel: 'admin'));

            return;
        }

        if (! $archivos) {
            Notification::make()->title('No hay archivos')->body('Elige archivos o pega una imagen con Ctrl+V.')->warning()->send();

            return;
        }
        $profile = CompanyProfile::query()->where('company_id', Auth::user()?->default_company_id)->first()
            ?? CompanyProfile::query()->first();

        $lector = app(ComprobanteLectorService::class);
        $leidos = 0;
        $manuales = 0;

        foreach ((array) $archivos as $ruta) {
            $comprobante = ComprobanteCompra::query()->create([
                'company_id'    => Auth::user()?->default_company_id,
                'creator_id'    => Auth::id(),
                'file_path'     => $ruta,
                'original_name' => basename($ruta),
                'mime_type'     => Storage::disk('public')->mimeType($ruta),
                'status'        => ComprobanteCompra::PENDIENTE,
            ]);

            $resultado = $lector->leer($comprobante, $profile);
            $resultado->status === ComprobanteCompra::LEIDO ? $leidos++ : $manuales++;
        }

        $this->form->fill([]);
        $this->pegados = [];

        Notification::make()
            ->title('Comprobantes guardados')
            ->body("Leídos automáticamente: {$leidos}. Para ingresar a mano: {$manuales}.")
            ->success()
            ->persistent()
            ->send();

        $this->redirect(RevisarComprobante::getUrl(panel: 'admin'));
    }

    /**
     * Descarta imágenes repetidas: por contenido (md5) dentro del lote y contra comprobantes aún pendientes.
     *
     * @param  array<int, string>  $rutas
     * @return array<int, string>
     */
    private function sinDuplicados(array $rutas): array
    {
        $vistos = [];
        foreach (ComprobanteCompra::query()
            ->whereIn('status', [ComprobanteCompra::PENDIENTE, ComprobanteCompra::LEIDO, ComprobanteCompra::MANUAL])
            ->get(['file_path']) as $existente) {
            $hash = $this->hashArchivo($existente->file_path);
            if ($hash !== null) {
                $vistos[$hash] = true;
            }
        }

        $unicas = [];
        foreach ($rutas as $ruta) {
            $hash = $this->hashArchivo($ruta) ?? ('ruta:'.$ruta);
            if (isset($vistos[$hash])) {
                continue;
            }

            $vistos[$hash] = true;
            $unicas[] = $ruta;
        }

        return $unicas;
    }

    private function hashArchivo(string $ruta): ?string
    {
        $disco = Storage::disk('public');
        if (! $disco->exists($ruta)) {
            return null;
        }

        $hash = @md5_file($disco->path($ruta));

        return $hash === false ? null : $hash;
    }
}
