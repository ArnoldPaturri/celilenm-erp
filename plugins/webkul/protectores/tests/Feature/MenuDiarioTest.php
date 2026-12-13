<?php

use Webkul\Accounting\Filament\Clusters\Vendors\Resources\BillResource;
use Webkul\Peru\Filament\Pages\SireReports;
use Webkul\Peru\Filament\Pages\SubirComprobante;
use Webkul\PluginManager\Filament\Resources\PluginResource;
use Webkul\Protectores\Filament\Pages\Mostrador;
use Webkul\Protectores\Support\ModulosOcultos;
use Webkul\Support\Filament\Customization\PanelCustomizer;

it('deja visible solo la ruta diaria de la tienda', function (): void {
    PanelCustomizer::flush();
    ModulosOcultos::register();

    $propiedad = new ReflectionProperty(PanelCustomizer::class, 'hiddenNavigationItems');
    $propiedad->setAccessible(true);
    $ocultos = $propiedad->getValue()['admin'] ?? [];

    expect($ocultos)->not->toHaveKey(Mostrador::class)
        ->not->toHaveKey(SubirComprobante::class)
        ->not->toHaveKey(SireReports::class)
        ->toHaveKey(BillResource::class)
        ->toHaveKey(PluginResource::class);

    PanelCustomizer::flush();
});
