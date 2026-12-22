<?php

namespace Webkul\Peru\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Webkul\Account\Models\Partner;
use Webkul\Accounting\Filament\Clusters\Vendors\Resources\BillResource;
use Webkul\Peru\Filament\Clusters\Peru;
use Webkul\Peru\Models\ComprobanteCompra;
use Webkul\Peru\Services\RegistroCompraService;
use Webkul\Support\Support\AccesoAdministrador;

class QuickPurchase extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-arrow-up';

    protected static ?string $navigationLabel = 'Registrar compra rápida';

    protected static ?string $title = 'Registrar compra (rápido)';

    protected static ?string $cluster = Peru::class;

    protected static ?int $navigationSort = 15;

    protected string $view = 'peru::filament.pages.quick-purchase';

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return AccesoAdministrador::permitido();
    }

    public function mount(): void
    {
        $this->form->fill([
            'invoice_date' => now()->format('Y-m-d'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Datos del comprobante')
                    ->description('Registra la compra con lo mínimo. Se crea una factura de proveedor en borrador separando la base y el IGV. Luego puedes abrirla para revisar o completar.')
                    ->schema([
                        Select::make('partner_id')
                            ->label('Proveedor')
                            ->searchable()
                            ->preload()
                            ->options(fn () => Partner::query()->orderBy('name')->limit(500)->pluck('name', 'id')->all())
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label('Nombre / Razón social')
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('tax_id')
                                    ->label('RUC / documento (opcional)')
                                    ->maxLength(20),
                            ])
                            ->createOptionUsing(function (array $data): int {
                                $partner = Partner::query()->create([
                                    'name'          => $data['name'],
                                    'tax_id'        => $data['tax_id'] ?? null,
                                    'sub_type'      => 'supplier',
                                    'supplier_rank' => 1,
                                ]);

                                return $partner->id;
                            })
                            ->required()
                            ->helperText('Selecciona un proveedor. Si no existe, usa "+ Crear opción" para registrarlo aquí mismo.'),
                        DatePicker::make('invoice_date')
                            ->label('Fecha del comprobante')
                            ->required(),
                        TextInput::make('ref')
                            ->label('Serie y número (SUNAT)')
                            ->placeholder('F008-5526')
                            ->required()
                            ->maxLength(50),
                        TextInput::make('amount_total')
                            ->label('Total (S/)')
                            ->numeric()
                            ->minValue(0.01)
                            ->required()
                            ->helperText('Incluye IGV; se separa automáticamente.'),
                        TextInput::make('description')
                            ->label('Descripción (opcional)')
                            ->placeholder('Ej. Compra de protectores / mercadería')
                            ->maxLength(255),
                        FileUpload::make('attachment')
                            ->label('Foto/PDF/XML del comprobante')
                            ->disk('local')
                            ->directory('peru/comprobantes/compras')
                            ->preserveFilenames()
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/gif', 'application/pdf', 'text/xml', 'application/xml', '.xml'])
                            ->helperText('Recomendado. Se adjunta al comprobante al guardar.'),
                    ])->columns(2),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('guardar')
                ->label('Guardar compra')
                ->action('save')
                ->color('primary'),
        ];
    }

    public function save(): void
    {
        abort_unless(AccesoAdministrador::permitido(), 403);

        $data = $this->form->getState();

        $companyId = Auth::user()?->default_company_id;
        if (! $companyId) {
            Notification::make()->title('Falta la empresa del usuario')->body('Pide al administrador que asigne tu empresa antes de registrar compras.')->danger()->send();

            return;
        }

        $amount = round((float) $data['amount_total'], 2);
        $ref = trim((string) $data['ref']);
        $name = trim((string) ($data['description'] ?? '')) ?: 'Compra '.$ref;
        $ruta = $this->rutaAdjunto($data['attachment'] ?? null);
        $disco = Storage::disk('local');

        $comprobante = ComprobanteCompra::query()->create([
            'company_id'    => $companyId,
            'creator_id'    => Auth::id(),
            'file_path'     => $ruta ?? '',
            'original_name' => $ruta ? basename($ruta) : '',
            'mime_type'     => $ruta ? ($disco->mimeType($ruta) ?: 'application/octet-stream') : null,
            'status'        => ComprobanteCompra::MANUAL,
            'extraido'      => [],
        ]);

        try {
            $move = app(RegistroCompraService::class)->registrar($comprobante, [
                'partner_id'    => (int) $data['partner_id'],
                'ref'           => $ref,
                'invoice_date'  => $data['invoice_date'],
                'ingresa_stock' => false,
                'origen'        => 'Registro rápido',
                'lineas'        => [[
                    'descripcion'     => $name,
                    'cantidad'        => 1,
                    'precio_unitario' => $amount,
                ]],
            ]);
        } catch (RuntimeException $e) {
            $comprobante->delete();

            Notification::make()->title('No se pudo registrar la compra')->body($e->getMessage())->danger()->persistent()->send();

            return;
        }

        Notification::make()
            ->title('Compra registrada (borrador)')
            ->body('Se creó la factura de proveedor con base e IGV separados y se adjuntó el comprobante (si subiste uno).')
            ->success()
            ->send();

        $this->redirect(BillResource::getUrl('edit', ['record' => $move->id], panel: 'admin'));
    }

    private function rutaAdjunto(mixed $adjunto): ?string
    {
        if (is_array($adjunto)) {
            $adjunto = reset($adjunto);
        }

        if (! is_string($adjunto) || $adjunto === '' || ! Storage::disk('local')->exists($adjunto)) {
            return null;
        }

        return $adjunto;
    }
}
