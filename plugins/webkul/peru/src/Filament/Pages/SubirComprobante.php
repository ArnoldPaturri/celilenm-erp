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
use Webkul\Support\Support\AccesoAdministrador;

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

    /** @var array<int, string> Rutas (disco privado) de imágenes pegadas desde el portapapeles. */
    public array $pegados = [];

    public static function canAccess(): bool
    {
        return AccesoAdministrador::permitido();
    }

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
                            ->disk('local')
                            ->directory('peru/comprobantes/compras')
                            ->preserveFilenames()
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/gif', 'application/pdf', 'text/xml', 'application/xml', '.xml'])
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
        abort_unless(AccesoAdministrador::permitido(), 403);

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
        Storage::disk('local')->put($ruta, $binario);

        $mimeReal = Storage::disk('local')->mimeType($ruta);
        if (! $mimeReal || ! str_starts_with($mimeReal, 'image/')) {
            Storage::disk('local')->delete($ruta);
            Notification::make()->title('Eso no es una imagen válida')->danger()->send();

            return;
        }

        $this->pegados[] = $ruta;
    }

    public function quitarPegado(int $indice): void
    {
        abort_unless(AccesoAdministrador::permitido(), 403);

        $ruta = $this->pegados[$indice] ?? null;
        if ($ruta) {
            Storage::disk('local')->delete($ruta);
            array_splice($this->pegados, $indice, 1);
        }
    }

    public function subir(): void
    {
        abort_unless(AccesoAdministrador::permitido(), 403);

        $companyId = Auth::user()?->default_company_id;
        if (! $companyId) {
            Notification::make()
                ->title('Tu usuario no tiene empresa asignada')
                ->body('Pide al administrador que asigne tu empresa antes de subir comprobantes.')
                ->danger()
                ->send();

            return;
        }

        $originales = array_merge((array) ($this->form->getState()['archivos'] ?? []), $this->pegados);
        $clasificacion = $this->clasificarDuplicados($originales);
        $archivos = $clasificacion['nuevas'];

        if (! $archivos) {
            if ($clasificacion['confirmadas'] > 0) {
                Notification::make()
                    ->title('Este comprobante ya está registrado')
                    ->body('Ya se usó en una compra confirmada. Si necesitas corregirla, revisa la compra que ya existe en lugar de subirla otra vez.')
                    ->warning()
                    ->persistent()
                    ->send();

                return;
            }

            if ($clasificacion['pendientes'] > 0) {
                Notification::make()
                    ->title('Este comprobante ya está pendiente')
                    ->body('Ya lo subiste y está esperando revisión, así que no se duplicó.')
                    ->warning()
                    ->persistent()
                    ->send();
                $this->redirect(RevisarComprobante::getUrl(panel: 'admin'));

                return;
            }

            Notification::make()->title('No hay archivos')->body('Elige archivos o pega una imagen con Ctrl+V.')->warning()->send();

            return;
        }
        $profile = CompanyProfile::query()->where('company_id', $companyId)->first();

        $lector = app(ComprobanteLectorService::class);
        $leidos = 0;
        $manuales = 0;

        foreach ((array) $archivos as $ruta) {
            $comprobante = ComprobanteCompra::query()->create([
                'company_id'    => $companyId,
                'creator_id'    => Auth::id(),
                'file_path'     => $ruta,
                'original_name' => basename($ruta),
                'mime_type'     => Storage::disk('local')->mimeType($ruta),
                'status'        => ComprobanteCompra::PENDIENTE,
            ]);

            $resultado = $lector->leer($comprobante, $profile);
            $resultado->status === ComprobanteCompra::LEIDO ? $leidos++ : $manuales++;
        }

        $this->form->fill([]);
        $this->pegados = [];

        $omitidos = $clasificacion['pendientes'] + $clasificacion['confirmadas'];
        $extra = $omitidos > 0 ? " Se omitieron {$omitidos} archivo(s) que ya estaban registrados." : '';

        Notification::make()
            ->title('Comprobantes guardados')
            ->body("Leídos automáticamente: {$leidos}. Para ingresar a mano: {$manuales}.{$extra}")
            ->success()
            ->persistent()
            ->send();

        $this->redirect(RevisarComprobante::getUrl(panel: 'admin'));
    }

    /**
     * Separa las imágenes nuevas de las que ya existen: por contenido (md5) dentro del lote y
     * contra comprobantes pendientes (leído/manual) o ya confirmados.
     *
     * @param  array<int, string>  $rutas
     * @return array{nuevas: array<int, string>, pendientes: int, confirmadas: int}
     */
    private function clasificarDuplicados(array $rutas): array
    {
        $vistos = [];
        foreach (ComprobanteCompra::query()
            ->whereIn('status', [
                ComprobanteCompra::PENDIENTE,
                ComprobanteCompra::LEIDO,
                ComprobanteCompra::MANUAL,
                ComprobanteCompra::CONFIRMADO,
            ])
            ->latest('id')
            ->limit(300)
            ->get(['file_path', 'status']) as $existente) {
            $hash = $this->hashArchivo($existente->file_path);
            if ($hash !== null) {
                $vistos[$hash] = $existente->status;
            }
        }

        $nuevas = [];
        $enLote = [];
        $pendientes = 0;
        $confirmadas = 0;

        foreach ($rutas as $ruta) {
            $hash = $this->hashArchivo($ruta) ?? ('ruta:'.$ruta);

            if (isset($enLote[$hash])) {
                continue;
            }

            $enLote[$hash] = true;

            if (isset($vistos[$hash])) {
                $vistos[$hash] === ComprobanteCompra::CONFIRMADO ? $confirmadas++ : $pendientes++;

                continue;
            }

            $nuevas[] = $ruta;
        }

        return [
            'nuevas'      => $nuevas,
            'pendientes'  => $pendientes,
            'confirmadas' => $confirmadas,
        ];
    }

    public function vistaPrevia(string $ruta): string
    {
        abort_unless(AccesoAdministrador::permitido(), 403);
        abort_unless(in_array($ruta, $this->pegados, true), 403);

        $disco = Storage::disk('local');

        if (! $disco->exists($ruta)) {
            return '';
        }

        $mime = $disco->mimeType($ruta) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode($disco->get($ruta));
    }

    private function hashArchivo(string $ruta): ?string
    {
        $disco = Storage::disk('local');
        if (! $disco->exists($ruta)) {
            return null;
        }

        $hash = @md5_file($disco->path($ruta));

        return $hash === false ? null : $hash;
    }
}
