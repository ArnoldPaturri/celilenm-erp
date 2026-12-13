<?php

namespace Webkul\Protectores\Support;

use Filament\Clusters\Cluster;
use Filament\Pages\Page;
use Filament\Resources\Resource;
use Webkul\Peru\Filament\Clusters\Peru;
use Webkul\Peru\Filament\Pages\SireReports;
use Webkul\Peru\Filament\Pages\SubirComprobante;
use Webkul\Protectores\Filament\Pages\CajaDelDia;
use Webkul\Protectores\Filament\Pages\Mostrador;
use Webkul\Protectores\Filament\Pages\StockConteo;
use Webkul\Support\Filament\Customization\PanelCustomizer;

class ModulosOcultos
{
    /**
     * Módulos de AureusERP que la tienda no usa. Se ocultan del panel (sin desinstalar,
     * así no se pierden datos ni se rompen dependencias).
     *
     * @var array<string, string>
     */
    private const MODULOS = [
        'Webkul\\Crm\\'           => 'crm',
        'Webkul\\Employee\\'      => 'employees',
        'Webkul\\Maintenance\\'   => 'maintenance',
        'Webkul\\Manufacturing\\' => 'manufacturing',
        'Webkul\\Project\\'       => 'projects',
        'Webkul\\Timesheet\\'     => 'timesheets',
        'Webkul\\TimeOff\\'       => 'time-off',
        'Webkul\\Recruitment\\'   => 'recruitments',
        'Webkul\\Website\\'       => 'website',
        'Webkul\\Blog\\'          => 'blogs',
        'Webkul\\Analytic\\'      => 'analytics',
        'Webkul\\FullCalendar\\'  => 'full-calendar',
    ];

    /** @var array<int, string>|null */
    private static ?array $recursosCache = null;

    /** @var array<int, string>|null */
    private static ?array $ocultosCache = null;

    public static function register(): void
    {
        if (self::$recursosCache === null) {
            $recursos = [];

            foreach (self::MODULOS as $namespace => $carpeta) {
                $src = base_path("plugins/webkul/{$carpeta}/src");

                if (! is_dir($src)) {
                    continue;
                }

                foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($src)) as $archivo) {
                    if ($archivo->getExtension() !== 'php' || ! str_ends_with($archivo->getBasename('.php'), 'Resource')) {
                        continue;
                    }

                    $relativo = substr($archivo->getPathname(), strlen($src) + 1, -4);
                    $clase = $namespace.str_replace(DIRECTORY_SEPARATOR, '\\', $relativo);

                    if (class_exists($clase) && is_subclass_of($clase, Resource::class)) {
                        $recursos[] = $clase;
                    }
                }
            }

            self::$recursosCache = $recursos;
        }

        PanelCustomizer::excludeResources('admin', self::$recursosCache);

        self::ocultarMenuDiario();
    }

    /**
     * Deja visible solo la ruta de trabajo diaria de la tienda:
     * Mostrador y, dentro de Perú, subir comprobantes y el control SIRE.
     * El resto se oculta del menú (las rutas siguen funcionando por enlace directo).
     */
    private static function ocultarMenuDiario(): void
    {
        $visibles = [
            Peru::class,
            SireReports::class,
            SubirComprobante::class,
            Mostrador::class,
            StockConteo::class,
            CajaDelDia::class,
        ];

        if (self::$ocultosCache !== null) {
            PanelCustomizer::hideNavigationItems('admin', self::$ocultosCache);

            return;
        }

        $ocultos = [];
        $basePlugins = base_path('plugins/webkul');

        // Solo plugins instalados/activos: escanear los demás puede cargar clases rotas (p. ej. Website).
        $carpetas = [
            'accounting', 'fields', 'invoices', 'inventories', 'partners', 'peru', 'plugin-manager',
            'point-of-sale', 'products', 'protectores', 'purchases', 'sales', 'security', 'support',
        ];

        foreach ($carpetas as $nombreCarpeta) {
            $carpetaPlugin = $basePlugins.DIRECTORY_SEPARATOR.$nombreCarpeta;
            $src = $carpetaPlugin.DIRECTORY_SEPARATOR.'src';
            if (! is_dir($src)) {
                continue;
            }

            $proveedores = glob($src.DIRECTORY_SEPARATOR.'*ServiceProvider.php') ?: [];
            if (! $proveedores) {
                continue;
            }

            if (! preg_match('/^\s*namespace\s+([^;]+);/m', (string) file_get_contents($proveedores[0]), $m)) {
                continue;
            }

            $namespaceBase = trim($m[1]);
            $archivos = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($src));

            foreach ($archivos as $archivo) {
                if ($archivo->getExtension() !== 'php') {
                    continue;
                }

                // Solo clases de Filament (incluye pantallas como Overview, Registers o Invoices).
                if (! str_contains($archivo->getPathname(), DIRECTORY_SEPARATOR.'Filament'.DIRECTORY_SEPARATOR)) {
                    continue;
                }

                $relativo = substr($archivo->getPathname(), strlen($src) + 1, -4);
                $clase = $namespaceBase.'\\'.str_replace(DIRECTORY_SEPARATOR, '\\', $relativo);

                if (in_array($clase, $visibles, true)) {
                    continue;
                }

                if (class_exists($clase)
                    && (is_subclass_of($clase, Resource::class)
                        || is_subclass_of($clase, Page::class)
                        || is_subclass_of($clase, Cluster::class))) {
                    $ocultos[] = $clase;
                }
            }
        }

        self::$ocultosCache = array_values(array_unique($ocultos));
        PanelCustomizer::hideNavigationItems('admin', self::$ocultosCache);
    }
}
