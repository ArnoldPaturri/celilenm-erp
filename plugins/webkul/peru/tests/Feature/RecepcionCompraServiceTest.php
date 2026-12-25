<?php

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';

use Webkul\Account\Models\Move as Factura;
use Webkul\Account\Models\Partner;
use Webkul\Inventory\Models\ProductQuantity;
use Webkul\Peru\Filament\Pages\RevisarComprobante;
use Webkul\Peru\Models\ComprobanteCompra;
use Webkul\Peru\Services\RecepcionCompraService;
use Webkul\Peru\Services\RegistroCompraService;
use Webkul\Product\Models\Product;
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

function crearCargadorAprobado(float $costo): int
{
    $fichas = app(FichaService::class);
    $ficha = $fichas->crearBorrador([
        'categoria'     => 'cargador',
        'marca'         => 'Anker',
        'producto'      => 'Cargador',
        'precio_compra' => $costo,
        'precio_venta'  => 35,
        'atributos'     => ['conector' => 'USB-C'],
    ]);
    $fichas->aprobar($ficha);

    return $ficha->product_id;
}

function compraDePrueba(string $referencia): Factura
{
    $factura = new Factura;
    $factura->partner_id = 1;
    $factura->company_id = 1;
    $factura->reference = $referencia;
    $factura->name = $referencia;

    return $factura;
}

function stockEnExistencias(int $productoId): float
{
    return (float) ProductQuantity::query()
        ->where('product_id', $productoId)
        ->where('location_id', 12)
        ->sum('quantity');
}

it('suma el stock en existencias al registrar la compra', function (): void {
    $productoId = crearCargadorAprobado(20);

    app(RecepcionCompraService::class)->registrar(compraDePrueba('TEST-STOCK-1'), [
        ['product_id' => $productoId, 'cantidad' => 3, 'precio' => 20],
    ]);

    expect(stockEnExistencias($productoId))->toBe(3.0);
});

it('recalcula el costo como promedio ponderado con las compras anteriores', function (): void {
    $productoId = crearCargadorAprobado(99);
    $servicio = app(RecepcionCompraService::class);

    $servicio->registrar(compraDePrueba('TEST-COSTO-1'), [
        ['product_id' => $productoId, 'cantidad' => 4, 'precio' => 20],
    ]);
    expect((float) Product::query()->findOrFail($productoId)->cost)->toBe(20.0);

    $servicio->registrar(compraDePrueba('TEST-COSTO-2'), [
        ['product_id' => $productoId, 'cantidad' => 6, 'precio' => 30],
    ]);

    expect((float) Product::query()->findOrFail($productoId)->cost)->toBe(26.0)
        ->and(stockEnExistencias($productoId))->toBe(10.0);
});

function crearTintaAprobada(): int
{
    $fichas = app(FichaService::class);
    $ficha = $fichas->crearBorrador([
        'categoria'     => 'tinta_impresion',
        'marca'         => 'Epson',
        'producto'      => 'Tinta para impresora',
        'precio_compra' => 99,
        'precio_venta'  => 40,
        'atributos'     => ['codigo_modelo' => '664', 'color_tinta' => 'Negro', 'compatibilidad' => 'EcoTank'],
    ]);
    $fichas->aprobar($ficha);

    return $ficha->product_id;
}

function confirmarCompra(string $referencia, float $subtotal, float $igv, bool $ingresaStock, int $productoId, ?int $partnerId = null): Factura
{
    $partner = $partnerId
        ? Partner::query()->findOrFail($partnerId)
        : Partner::query()->create([
            'name'          => 'TEST PROVEEDOR '.uniqid(),
            'tax_id'        => '2099999999'.random_int(10, 99),
            'sub_type'      => 'supplier',
            'supplier_rank' => 1,
        ]);

    $comprobante = ComprobanteCompra::query()->create([
        'company_id'    => 1,
        'creator_id'    => 1,
        'file_path'     => 'peru/comprobantes/test/nope.pdf',
        'original_name' => 'nope.pdf',
        'mime_type'     => 'application/pdf',
        'status'        => ComprobanteCompra::LEIDO,
        'extraido'      => [],
    ]);

    $pagina = new RevisarComprobante;
    $metodo = new ReflectionMethod($pagina, 'crearCompra');
    $metodo->setAccessible(true);

    return $metodo->invoke($pagina, $comprobante, [
        'partner_id'    => $partner->id,
        'ref'           => $referencia,
        'invoice_date'  => '2026-11-09',
        'subtotal'      => $subtotal,
        'igv'           => $igv,
        'ingresa_stock' => $ingresaStock,
        'lineas'        => [[
            'producto_id'      => $productoId,
            'cantidad'         => 4,
            'precio_unitario'  => 30.50,
            'codigo_proveedor' => '664',
            'descripcion'      => 'TINTA EPSON 664 BLACK ECOTANK',
        ]],
    ]);
}

it('registra una compra histórica sin IGV en el costo y sin sumar stock', function (): void {
    $productoId = crearTintaAprobada();

    $factura = confirmarCompra('F008-00005526', 103.39, 18.61, false, $productoId);

    expect($factura->reference)->toBe('F008-00005526')
        ->and($factura->name)->toBe('F008-00005526')
        ->and((float) $factura->amount_total)->toBe(122.0)
        ->and((float) $factura->amount_untaxed)->toBe(103.39)
        ->and((float) $factura->amount_tax)->toBe(18.61)
        ->and(stockEnExistencias($productoId))->toBe(0.0);

    $lineas = $factura->lines()->get();
    expect($lineas->count())->toBe(3)
        ->and((float) $lineas->firstWhere('display_type', 'product')->price_subtotal)->toBe(103.39)
        ->and((float) $lineas->firstWhere('display_type', 'tax')->debit)->toBe(18.61);
});

it('ingresa stock al costo neto cuando la compra no es histórica', function (): void {
    $productoId = crearTintaAprobada();

    $factura = confirmarCompra('F008-00005527', 103.39, 18.61, true, $productoId);

    expect($factura->reference)->toBe('F008-00005527')
        ->and($factura->name)->toBe('F008-00005527')
        ->and(stockEnExistencias($productoId))->toBe(4.0)
        ->and((float) Product::query()->findOrFail($productoId)->cost)->toBe(25.85);
});

it('promedia el costo una sola vez si el producto viene en dos lineas', function (): void {
    $productoId = crearCargadorAprobado(99);

    app(RecepcionCompraService::class)->registrar(compraDePrueba('TEST-COSTO-DOBLE'), [
        ['product_id' => $productoId, 'cantidad' => 2, 'precio' => 10],
        ['product_id' => $productoId, 'cantidad' => 2, 'precio' => 20],
    ]);

    expect((float) Product::query()->findOrFail($productoId)->cost)->toBe(15.0)
        ->and(stockEnExistencias($productoId))->toBe(4.0);
});

it('guarda marca y nombre en mayusculas y sin tildes', function (): void {
    $ficha = app(FichaService::class)->crearBorrador([
        'categoria'     => 'cargador',
        'marca'         => 'Génerico',
        'producto'      => 'Cargador',
        'precio_compra' => 11.80,
        'precio_venta'  => 25,
        'atributos'     => ['conector' => 'USB-C'],
    ]);

    expect($ficha->marca)->toBe('GENERICO')
        ->and($ficha->producto->name)->toBe('CARGADOR · GENERICO · USB-C')
        ->and((float) $ficha->producto->cost)->toBe(10.0);
});

it('no registra dos veces la misma compra del mismo proveedor', function (): void {
    $productoId = crearTintaAprobada();
    $partner = Partner::query()->create([
        'name'          => 'TEST PROVEEDOR DUP '.uniqid(),
        'tax_id'        => '2088888888'.random_int(10, 99),
        'sub_type'      => 'supplier',
        'supplier_rank' => 1,
    ]);

    confirmarCompra('F008-00005536', 103.39, 18.61, false, $productoId, $partner->id);

    confirmarCompra('F008-00005536', 103.39, 18.61, false, $productoId, $partner->id);
})->throws(RuntimeException::class);

it('no duplica la factura ni el stock si se confirma dos veces el mismo comprobante', function (): void {
    $productoId = crearTintaAprobada();
    $partner = Partner::query()->create([
        'name'          => 'TEST PROVEEDOR DOBLE CLIC '.uniqid(),
        'tax_id'        => '2077777777'.random_int(10, 99),
        'sub_type'      => 'supplier',
        'supplier_rank' => 1,
    ]);
    $comprobante = ComprobanteCompra::query()->create([
        'company_id'    => 1,
        'creator_id'    => 1,
        'file_path'     => 'peru/comprobantes/test/doble-clic.pdf',
        'original_name' => 'doble-clic.pdf',
        'mime_type'     => 'application/pdf',
        'status'        => ComprobanteCompra::LEIDO,
        'extraido'      => [],
    ]);
    $datos = [
        'partner_id'    => $partner->id,
        'ref'           => 'F008-00009991',
        'invoice_date'  => '2026-11-09',
        'subtotal'      => 103.39,
        'igv'           => 18.61,
        'ingresa_stock' => true,
        'lineas'        => [[
            'producto_id'     => $productoId,
            'cantidad'        => 4,
            'precio_unitario' => 30.50,
        ]],
    ];
    $servicio = app(RegistroCompraService::class);

    $servicio->registrar($comprobante, $datos);

    expect(fn () => $servicio->registrar($comprobante->fresh(), $datos))
        ->toThrow(RuntimeException::class, 'ya fue registrado');

    expect(Factura::query()->where('reference', 'F008-00009991')->count())->toBe(1)
        ->and(stockEnExistencias($productoId))->toBe(4.0)
        ->and($comprobante->fresh()->status)->toBe(ComprobanteCompra::CONFIRMADO);
});

it('no usa el almacen de otra empresa al ingresar stock', function (): void {
    $productoId = crearCargadorAprobado(20);
    $factura = compraDePrueba('TEST-SIN-ALMACEN');
    $factura->company_id = 99999;

    expect(fn () => app(RecepcionCompraService::class)->registrar($factura, [
        ['product_id' => $productoId, 'cantidad' => 1, 'precio' => 20],
    ]))->toThrow(RuntimeException::class, 'No hay almac');
});

it('registra una linea de compra rapida sin producto separando el igv y sin stock', function (): void {
    $partner = Partner::query()->create([
        'name'          => 'TEST PROVEEDOR RAPIDO '.uniqid(),
        'tax_id'        => '2066666666'.random_int(10, 99),
        'sub_type'      => 'supplier',
        'supplier_rank' => 1,
    ]);
    $comprobante = ComprobanteCompra::query()->create([
        'company_id'    => 1,
        'creator_id'    => 1,
        'file_path'     => '',
        'original_name' => '',
        'mime_type'     => null,
        'status'        => ComprobanteCompra::MANUAL,
        'extraido'      => [],
    ]);

    $factura = app(RegistroCompraService::class)->registrar($comprobante, [
        'partner_id'    => $partner->id,
        'ref'           => 'F008-00007771',
        'invoice_date'  => '2026-11-10',
        'ingresa_stock' => false,
        'origen'        => 'Registro rápido',
        'lineas'        => [[
            'descripcion'     => 'Compra de protectores',
            'cantidad'        => 1,
            'precio_unitario' => 118,
        ]],
    ]);

    $gasto = $factura->lines()->get()->firstWhere('display_type', 'product');

    expect((float) $factura->amount_untaxed)->toBe(100.0)
        ->and((float) $factura->amount_tax)->toBe(18.0)
        ->and((float) $factura->amount_total)->toBe(118.0)
        ->and($factura->invoice_origin)->toBe('Registro rápido')
        ->and($factura->attachments()->count())->toBe(0)
        ->and($gasto->product_id)->toBeNull()
        ->and($gasto->name)->toBe('Compra de protectores')
        ->and((float) $gasto->price_subtotal)->toBe(100.0)
        ->and($factura->lines()->where('display_type', 'tax')->count())->toBe(1)
        ->and($comprobante->fresh()->status)->toBe(ComprobanteCompra::CONFIRMADO);
});

it('migra las compras antiguas al numero SUNAT sin tocar las demas', function (): void {
    $productoId = crearTintaAprobada();
    $antigua = confirmarCompra('F008-00005530', 103.39, 18.61, false, $productoId);
    $antigua->name = 'BILL/2026/12/0099';
    $antigua->reference = 'F008-5530';
    $antigua->saveQuietly();

    $nueva = confirmarCompra('F008-00005531', 103.39, 18.61, false, $productoId);

    $migracion = require __DIR__.'/../../database/migrations/2026_12_25_000001_normalizar_numero_compras_sunat.php';
    $migracion->up();

    expect($antigua->refresh()->name)->toBe('F008-00005530')
        ->and($antigua->reference)->toBe('F008-00005530')
        ->and($nueva->refresh()->name)->toBe('F008-00005531')
        ->and($nueva->reference)->toBe('F008-00005531');
});

it('no permite ingresar stock con una linea sin producto', function (): void {
    $partner = Partner::query()->create([
        'name'          => 'TEST PROVEEDOR SIN PRODUCTO '.uniqid(),
        'tax_id'        => '2065555555'.random_int(10, 99),
        'sub_type'      => 'supplier',
        'supplier_rank' => 1,
    ]);
    $comprobante = ComprobanteCompra::query()->create([
        'company_id'    => 1,
        'creator_id'    => 1,
        'file_path'     => '',
        'original_name' => '',
        'mime_type'     => null,
        'status'        => ComprobanteCompra::MANUAL,
        'extraido'      => [],
    ]);

    expect(fn () => app(RegistroCompraService::class)->registrar($comprobante, [
        'partner_id'    => $partner->id,
        'ref'           => 'F008-00007772',
        'invoice_date'  => '2026-11-10',
        'ingresa_stock' => true,
        'lineas'        => [[
            'descripcion'     => 'Compra sin producto',
            'cantidad'        => 1,
            'precio_unitario' => 118,
        ]],
    ]))->toThrow(RuntimeException::class, 'todas las líneas deben tener un producto');

    expect($comprobante->fresh()->status)->toBe(ComprobanteCompra::MANUAL)
        ->and(Factura::query()->where('reference', 'F008-00007772')->count())->toBe(0);
});
