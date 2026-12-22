<?php

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';

use Webkul\Peru\Filament\Pages\SireReports;
use Webkul\Peru\Filament\Pages\SubirComprobante;
use Webkul\Protectores\Filament\Pages\AsistenteProducto;
use Webkul\Protectores\Filament\Pages\CajaDelDia;
use Webkul\Protectores\Filament\Pages\StockConteo;
use Webkul\Security\Models\User;
use Webkul\Support\Support\AccesoAdministrador;

beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('products');
    TestBootstrapHelper::ensurePluginInstalled('accounts');
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    TestBootstrapHelper::ensurePluginInstalled('protectores');
    TestBootstrapHelper::ensurePluginInstalled('peru');
});

it('permite las paginas de Peru al administrador', function (): void {
    $this->actingAs(User::query()->findOrFail(1));

    expect(AccesoAdministrador::permitido())->toBeTrue()
        ->and(SubirComprobante::canAccess())->toBeTrue()
        ->and(SireReports::canAccess())->toBeTrue()
        ->and(StockConteo::canAccess())->toBeTrue()
        ->and(CajaDelDia::canAccess())->toBeTrue()
        ->and(AsistenteProducto::canAccess())->toBeTrue();
});

it('niega las paginas de Peru a un usuario sin rol de administrador', function (): void {
    $usuario = User::withoutEvents(fn (): User => User::factory()->create());
    $this->actingAs($usuario);

    expect(AccesoAdministrador::permitido())->toBeFalse()
        ->and(SubirComprobante::canAccess())->toBeFalse()
        ->and(SireReports::canAccess())->toBeFalse()
        ->and(StockConteo::canAccess())->toBeFalse()
        ->and(CajaDelDia::canAccess())->toBeFalse()
        ->and(AsistenteProducto::canAccess())->toBeFalse();
});

it('no deja entrar a visitantes sin sesion', function (): void {
    auth()->logout();

    expect(AccesoAdministrador::permitido())->toBeFalse();
});
