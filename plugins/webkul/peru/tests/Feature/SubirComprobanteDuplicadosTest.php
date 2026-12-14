<?php

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';

use Illuminate\Support\Facades\Storage;
use Webkul\Peru\Filament\Pages\SubirComprobante;
use Webkul\Peru\Models\ComprobanteCompra;
use Webkul\Security\Models\User;

beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('products');
    TestBootstrapHelper::ensurePluginInstalled('accounts');
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    TestBootstrapHelper::ensurePluginInstalled('protectores');
    TestBootstrapHelper::ensurePluginInstalled('peru');
    $this->actingAs(User::query()->findOrFail(1));
    Storage::fake('local');

    $this->clasificar = function (array $rutas): array {
        $metodo = new ReflectionMethod(SubirComprobante::class, 'clasificarDuplicados');
        $metodo->setAccessible(true);

        return $metodo->invoke(new SubirComprobante, $rutas);
    };
});

it('descarta la misma imagen subida dos veces en el mismo lote', function (): void {
    Storage::disk('local')->put('test/a.png', 'mismo-contenido');
    Storage::disk('local')->put('test/b.png', 'mismo-contenido');
    Storage::disk('local')->put('test/c.jpg', 'otro-contenido');

    $resultado = ($this->clasificar)(['test/a.png', 'test/b.png', 'test/c.jpg']);

    expect($resultado['nuevas'])->toBe(['test/a.png', 'test/c.jpg'])
        ->and($resultado['pendientes'])->toBe(0)
        ->and($resultado['confirmadas'])->toBe(0);
});

it('avisa cuando la imagen ya estÃ¡ registrada en una compra confirmada', function (): void {
    Storage::disk('local')->put('test/ya-registrada.png', 'contenido-confirmado');

    ComprobanteCompra::query()->create([
        'company_id'    => 1,
        'creator_id'    => 1,
        'file_path'     => 'test/ya-registrada.png',
        'original_name' => 'ya-registrada.png',
        'status'        => ComprobanteCompra::CONFIRMADO,
    ]);

    $resultado = ($this->clasificar)(['test/ya-registrada.png']);

    expect($resultado['nuevas'])->toBe([])
        ->and($resultado['confirmadas'])->toBe(1)
        ->and($resultado['pendientes'])->toBe(0);
});

it('avisa cuando la imagen ya estÃ¡ pendiente de revisiÃ³n', function (): void {
    Storage::disk('local')->put('test/pendiente.png', 'contenido-pendiente');

    ComprobanteCompra::query()->create([
        'company_id'    => 1,
        'creator_id'    => 1,
        'file_path'     => 'test/pendiente.png',
        'original_name' => 'pendiente.png',
        'status'        => ComprobanteCompra::LEIDO,
    ]);

    $resultado = ($this->clasificar)(['test/pendiente.png']);

    expect($resultado['nuevas'])->toBe([])
        ->and($resultado['pendientes'])->toBe(1)
        ->and($resultado['confirmadas'])->toBe(0);
});
