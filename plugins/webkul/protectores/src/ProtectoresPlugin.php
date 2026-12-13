<?php

namespace Webkul\Protectores;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Filament\View\PanelsRenderHook;
use Webkul\PluginManager\Package;

class ProtectoresPlugin implements Plugin
{
    public function getId(): string
    {
        return 'protectores';
    }

    public static function make(): static
    {
        return app(static::class);
    }

    public function register(Panel $panel): void
    {
        if (! Package::isPluginInstalled($this->getId())) {
            return;
        }

        $panel
            ->when($panel->getId() == 'admin', function (Panel $panel) {
                $panel
                    ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('protectores::estilos'))
                    ->discoverResources(
                        in: __DIR__.'/Filament/Resources',
                        for: 'Webkul\\Protectores\\Filament\\Resources'
                    )
                    ->discoverPages(
                        in: __DIR__.'/Filament/Pages',
                        for: 'Webkul\\Protectores\\Filament\\Pages'
                    )
                    ->discoverClusters(
                        in: __DIR__.'/Filament/Clusters',
                        for: 'Webkul\\Protectores\\Filament\\Clusters'
                    );
            });
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
