<?php

namespace Webkul\Protectores;

use Filament\Panel;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Webkul\PluginManager\Console\Commands\InstallCommand;
use Webkul\PluginManager\Console\Commands\UninstallCommand;
use Webkul\PluginManager\Package;
use Webkul\PluginManager\PackageServiceProvider;
use Webkul\Product\Filament\Resources\ProductResource\Support\ProductSchemaRegistry;
use Webkul\Product\Models\Product;
use Webkul\Protectores\Filament\Components\FichaProtector;
use Webkul\Protectores\Models\Adicional;
use Webkul\Protectores\Models\Material;
use Webkul\Protectores\Models\ModeloEquipo;
use Webkul\Protectores\Policies\CatalogoPolicy;
use Webkul\Protectores\Support\ModulosOcultos;

class ProtectoresServiceProvider extends PackageServiceProvider
{
    public static string $name = 'protectores';

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasViews()
            ->hasTranslations()
            ->hasMigrations([
                '2026_12_05_000001_create_protectores_modelos_table',
                '2026_12_05_000002_create_protectores_compatibilidades_table',
                '2026_12_05_000003_create_protectores_materiales_table',
                '2026_12_05_000004_create_protectores_adicionales_table',
                '2026_12_05_000005_create_protectores_producto_material_table',
                '2026_12_05_000006_create_protectores_producto_adicional_table',
                '2026_12_11_000001_create_protectores_fichas_table',
                '2026_12_11_000002_create_protectores_alias_proveedor_table',
                '2026_12_13_000001_configurar_empresa_e_igv',
            ])
            ->runsMigrations()
            ->hasSeeder('Webkul\\Protectores\\Database\\Seeders\\DatabaseSeeder')
            ->hasDependencies([
                'products',
            ])
            ->icon('protectores')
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
        $this->app['translation.loader']->addPath(__DIR__.'/../resources/lang');

        ModulosOcultos::register();

        foreach ([ModeloEquipo::class, Material::class, Adicional::class] as $model) {
            Gate::policy($model, CatalogoPolicy::class);
        }

        Product::resolveRelationUsing('modelosCompatibles', fn (Product $product) => $product
            ->belongsToMany(ModeloEquipo::class, 'protectores_compatibilidades', 'product_id', 'modelo_id')->withTimestamps());
        Product::resolveRelationUsing('materialesProtector', fn (Product $product) => $product
            ->belongsToMany(Material::class, 'protectores_producto_material', 'product_id', 'material_id')->withTimestamps());
        Product::resolveRelationUsing('adicionalesProtector', fn (Product $product) => $product
            ->belongsToMany(Adicional::class, 'protectores_producto_adicional', 'product_id', 'adicional_id')->withTimestamps());

        if (! Package::isPluginInstalled(static::$name)) {
            return;
        }

        ProductSchemaRegistry::form('left.general.after', fn () => FichaProtector::make());
        ProductSchemaRegistry::eagerLoad(['modelosCompatibles']);
        ProductSchemaRegistry::table('columns', fn () => TextColumn::make('equipos')
            ->label('Equipos compatibles')
            ->state(fn (Product $record): array => $record->modelosCompatibles
                ->map(fn (ModeloEquipo $modelo): string => "{$modelo->marca} {$modelo->modelo}")->all())
            ->listWithLineBreaks()
            ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas(
                'modelosCompatibles',
                fn (Builder $models): Builder => $models->whereLike('marca', "%{$search}%")->orWhereLike('modelo', "%{$search}%"),
            )));
    }

    public function packageRegistered(): void
    {
        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(ProtectoresPlugin::make());
        });
    }
}
