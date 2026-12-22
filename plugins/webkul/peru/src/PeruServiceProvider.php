<?php

namespace Webkul\Peru;

use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Panel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Webkul\Peru\Console\Commands\DescargarSireCommand;
use Webkul\Peru\Models\CompanyProfile;
use Webkul\Peru\Policies\CompanyProfilePolicy;
use Webkul\PluginManager\Console\Commands\InstallCommand;
use Webkul\PluginManager\Console\Commands\UninstallCommand;
use Webkul\PluginManager\Package;
use Webkul\PluginManager\PackageServiceProvider;
use Webkul\PointOfSale\Filament\Admin\Clusters\Orders\Resources\OrderResource\Pages\EditOrder;
use Webkul\PointOfSale\Filament\Admin\Clusters\Orders\Resources\OrderResource\Pages\ViewOrder;
use Webkul\PointOfSale\Models\Order;
use Webkul\Support\Filament\Customization\PanelCustomizer;

class PeruServiceProvider extends PackageServiceProvider
{
    public static string $name = 'peru';

    public static string $viewNamespace = 'peru';

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasViews()
            ->hasTranslations()
            ->hasConfigFile('peru')
            ->hasMigrations([
                '2026_12_05_000001_create_peru_ubigeos_table',
                '2026_12_05_000002_create_peru_company_profiles_table',
                '2026_12_05_000003_create_peru_sunat_documents_table',
                '2026_12_08_000001_encrypt_peru_profile_secrets',
                '2026_12_08_000002_correct_peru_tax_country',
                '2026_12_09_000001_add_sire_credentials_to_peru_company_profiles_table',
                '2026_12_11_000001_create_peru_comprobantes_compra_table',
                '2026_12_11_000002_add_ingresa_stock_to_peru_comprobantes_compra_table',
            ])
            ->runsMigrations()
            ->hasSeeder('Webkul\\Peru\\Database\\Seeders\\DatabaseSeeder')
            ->hasDependencies([
                'accounts',
            ])
            ->icon('peru')
            ->hasInstallCommand(function (InstallCommand $command) {
                $command
                    ->installDependencies()
                    ->runsMigrations()
                    ->runsSeeders();
            })
            ->hasUninstallCommand(function (UninstallCommand $command) {});
    }

    public function packageBooted(): void
    {
        Gate::policy(CompanyProfile::class, CompanyProfilePolicy::class);

        self::registrarAccionConstanciaSunat();

        if ($this->app->runningInConsole()) {
            $this->commands([
                DescargarSireCommand::class,
            ]);
        }
    }

    public function packageRegistered(): void
    {
        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(PeruPlugin::make());
        });
    }

    /**
     * Boton "Adjuntar constancia SUNAT" en el pedido del POS (ver/editar):
     * guarda la constancia emitida en el portal como adjunto del pedido,
     * sin tocar el plugin de punto de venta.
     */
    public static function registrarAccionConstanciaSunat(): void
    {
        $fabrica = function (?Order $record): array {
            if (! $record) {
                return [];
            }

            return [
                Action::make('adjuntarConstanciaSunat')
                    ->label('Adjuntar constancia SUNAT')
                    ->icon('heroicon-o-paper-clip')
                    ->color('gray')
                    ->form([
                        TextInput::make('serie_numero')
                            ->label('Serie y número SUNAT')
                            ->placeholder('B001-000012')
                            ->maxLength(50),
                        FileUpload::make('archivo')
                            ->label('Constancia (foto/PDF/XML)')
                            ->disk('local')
                            ->directory('peru/comprobantes/ventas')
                            ->preserveFilenames()
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/gif', 'application/pdf', 'text/xml', 'application/xml', '.xml'])
                            ->maxSize(10240)
                            ->required(),
                    ])
                    ->action(function (array $data, Order $record): void {
                        $ruta = is_array($data['archivo'] ?? null)
                            ? ($data['archivo'][0] ?? null)
                            : ($data['archivo'] ?? null);

                        if (! is_string($ruta) || ! Storage::disk('local')->exists($ruta)) {
                            Notification::make()->title('No se guardó la constancia')->body('El archivo no se encontró. Inténtalo de nuevo.')->danger()->send();

                            return;
                        }

                        $serie = trim((string) ($data['serie_numero'] ?? ''));
                        $nombre = basename($ruta);
                        if ($serie !== '' && ! str_contains($nombre, $serie)) {
                            $nombre = $serie.'_'.$nombre;
                        }

                        $record->attachments()->create([
                            'company_id'         => $record->company_id,
                            'creator_id'         => Auth::id(),
                            'file_size'          => Storage::disk('local')->size($ruta),
                            'name'               => $nombre,
                            'file_path'          => $ruta,
                            'original_file_name' => $nombre,
                            'mime_type'          => Storage::disk('local')->mimeType($ruta) ?: 'application/octet-stream',
                        ]);

                        Notification::make()
                            ->title('Constancia guardada')
                            ->body('Quedó adjunta a este pedido'.($serie !== '' ? " ({$serie})" : '').'.')
                            ->success()
                            ->send();
                    }),
            ];
        };

        PanelCustomizer::headerActions(ViewOrder::class, $fabrica);
        PanelCustomizer::headerActions(EditOrder::class, $fabrica);
    }
}
