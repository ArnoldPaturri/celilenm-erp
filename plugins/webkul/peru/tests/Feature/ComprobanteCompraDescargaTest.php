<?php

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';

use Illuminate\Support\Facades\Storage;
use Webkul\Peru\Models\ComprobanteCompra;
use Webkul\Security\Models\User;

beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('products');
    TestBootstrapHelper::ensurePluginInstalled('accounts');
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    TestBootstrapHelper::ensurePluginInstalled('protectores');
    TestBootstrapHelper::ensurePluginInstalled('peru');
    Storage::fake('local');
});

function comprobanteDeCompra(int $companyId, string $ruta, bool $conArchivo = true): ComprobanteCompra
{
    if ($conArchivo) {
        Storage::disk('local')->put($ruta, 'contenido-de-prueba');
    }

    return ComprobanteCompra::query()->create([
        'company_id'    => $companyId,
        'creator_id'    => 1,
        'file_path'     => $ruta,
        'original_name' => basename($ruta),
        'mime_type'     => 'image/png',
        'status'        => ComprobanteCompra::LEIDO,
    ]);
}

it('pide iniciar sesion para ver un comprobante de compra', function (): void {
    $usuario = User::query()->findOrFail(1);
    $comprobante = comprobanteDeCompra((int) $usuario->default_company_id, 'peru/comprobantes/compras/test-sesion.png');

    $this->get(route('peru.comprobantes.ver', $comprobante))->assertRedirectContains('login');
});

it('entrega el comprobante a un usuario de la misma empresa', function (): void {
    $usuario = User::query()->findOrFail(1);
    $comprobante = comprobanteDeCompra((int) $usuario->default_company_id, 'peru/comprobantes/compras/test-ok.png');

    $this->actingAs($usuario)
        ->get(route('peru.comprobantes.ver', $comprobante))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('Content-Disposition', 'inline; filename=test-ok.png');
});

it('responde 404 si el archivo ya no existe', function (): void {
    $usuario = User::query()->findOrFail(1);
    $comprobante = comprobanteDeCompra((int) $usuario->default_company_id, 'peru/comprobantes/compras/no-existe.png', false);

    $this->actingAs($usuario)
        ->get(route('peru.comprobantes.ver', $comprobante))
        ->assertNotFound();
});

it('niega el comprobante a un usuario sin empresa asignada', function (): void {
    $admin = User::query()->findOrFail(1);
    $sinEmpresa = User::withoutEvents(fn (): User => User::factory()->create(['default_company_id' => null]));
    $comprobante = comprobanteDeCompra((int) $admin->default_company_id, 'peru/comprobantes/compras/test-sin-empresa.png');

    $this->actingAs($sinEmpresa)
        ->get(route('peru.comprobantes.ver', $comprobante))
        ->assertForbidden();
});

it('niega el comprobante a un usuario sin rol de administrador', function (): void {
    $admin = User::query()->findOrFail(1);
    $sinRol = User::withoutEvents(fn (): User => User::factory()->create(['default_company_id' => $admin->default_company_id]));
    $comprobante = comprobanteDeCompra((int) $admin->default_company_id, 'peru/comprobantes/compras/test-sin-rol.png');

    $this->actingAs($sinRol)
        ->get(route('peru.comprobantes.ver', $comprobante))
        ->assertForbidden();
});
