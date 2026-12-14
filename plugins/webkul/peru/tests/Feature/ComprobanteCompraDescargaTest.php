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

    $this->get(route('peru.comprobantes.ver', $comprobante))->assertRedirect();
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
