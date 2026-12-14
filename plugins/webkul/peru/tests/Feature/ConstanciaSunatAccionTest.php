<?php

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';

use Webkul\Peru\PeruServiceProvider;
use Webkul\PointOfSale\Filament\Admin\Clusters\Orders\Resources\OrderResource\Pages\ViewOrder;
use Webkul\PointOfSale\Models\Order;
use Webkul\Support\Filament\Customization\PanelCustomizer;

it('muestra el boton de constancia SUNAT en el pedido del POS', function (): void {
    PanelCustomizer::flush();
    PeruServiceProvider::registrarAccionConstanciaSunat();

    $nombres = array_map(
        fn ($action): string => $action->getName(),
        PanelCustomizer::headerActionsFor(ViewOrder::class, new Order),
    );

    expect($nombres)->toContain('adjuntarConstanciaSunat')
        ->and(PanelCustomizer::headerActionsFor(ViewOrder::class, null))->toBeEmpty();

    PanelCustomizer::flush();
});

beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('products');
    TestBootstrapHelper::ensurePluginInstalled('accounts');
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    TestBootstrapHelper::ensurePluginInstalled('protectores');
    TestBootstrapHelper::ensurePluginInstalled('peru');
});
