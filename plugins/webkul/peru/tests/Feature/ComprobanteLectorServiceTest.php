<?php

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';

use Webkul\Account\Models\Partner;
use Webkul\Peru\Services\ComprobanteLectorService;
use Webkul\Protectores\Services\AliasService;
use Webkul\Protectores\Services\FichaService;
use Webkul\Security\Models\User;

beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('products');
    TestBootstrapHelper::ensurePluginInstalled('accounts');
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    TestBootstrapHelper::ensurePluginInstalled('protectores');
    TestBootstrapHelper::ensurePluginInstalled('peru');
    $this->actingAs(User::query()->findOrFail(1));
});

it('aplica la memoria del proveedor aunque la foto no muestre su RUC', function (): void {
    $fichas = app(FichaService::class);
    $ficha = $fichas->crearBorrador([
        'categoria'     => 'tinta_impresion',
        'marca'         => 'Epson',
        'producto'      => 'Tinta para impresora',
        'precio_compra' => 25.85,
        'precio_venta'  => 40,
        'atributos'     => ['codigo_modelo' => 'T544120-AL', 'color_tinta' => 'Negro', 'compatibilidad' => 'L3110'],
    ]);
    $fichas->aprobar($ficha);

    $partner = Partner::query()->where('tax_id', '20606459387')->first()
        ?? Partner::query()->create([
            'name'          => 'GRUPO MARVO E.I.R.L.',
            'tax_id'        => '20606459387',
            'sub_type'      => 'supplier',
            'supplier_rank' => 1,
        ]);

    app(AliasService::class)->recordar(
        $partner->id,
        'T544120-AL',
        'BOTELLA TINTA EPSON T544120-AL NEGRO PARA L3110',
        $ficha->product_id,
    );

    $servicio = app(ComprobanteLectorService::class);
    $metodo = new ReflectionMethod($servicio, 'aplicarMemoria');
    $metodo->setAccessible(true);

    $resultado = $metodo->invoke($servicio, [
        'proveedor_ruc'    => '',
        'proveedor_nombre' => 'GRUPO MARVO EIRL',
        'lineas'           => [[
            'codigo_proveedor' => 'T544120-AL',
            'descripcion'      => 'BOTELLA TINTA EPSON T544120-AL NEGRO PARA L3110',
            'producto_id'      => null,
        ]],
    ]);

    expect($resultado['lineas'][0]['producto_id'])->toBe($ficha->product_id)
        ->and($resultado['lineas'][0]['fuente'])->toBe('memoria');
});

it('normaliza la serie conservándola y quitando ceros solo del número', function (string $entrada, string $esperado): void {
    $metodo = new ReflectionMethod(ComprobanteLectorService::class, 'normalizarReferencia');
    $metodo->setAccessible(true);

    expect($metodo->invoke(app(ComprobanteLectorService::class), $entrada))->toBe($esperado);
})->with([
    'factura grupo marvo'  => ['F008-00005536', 'F008-5536'],
    'serie corta de la IA' => ['F8-5536', 'F008-5536'],
    'boleta'               => ['EB01-00000001', 'EB01-1'],
    'factura propia'       => ['E001-0000000001', 'E001-1'],
]);

it('comprime la imagen a JPEG antes de enviarla a la IA', function (): void {
    $png = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAADH/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAwDAQACEQMRAD8AvwH/2Q==');

    $metodo = new ReflectionMethod(ComprobanteLectorService::class, 'comprimirImagen');
    $metodo->setAccessible(true);

    $salida = $metodo->invoke(app(ComprobanteLectorService::class), $png);

    expect($salida)->not->toBeNull()
        ->and(str_starts_with($salida, "\xFF\xD8"))->toBeTrue();
});
