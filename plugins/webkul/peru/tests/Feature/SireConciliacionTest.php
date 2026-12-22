<?php

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';

use Illuminate\Support\Facades\Storage;
use Webkul\Account\Models\Journal;
use Webkul\Account\Models\Move;
use Webkul\Peru\Models\CompanyProfile;
use Webkul\Peru\Services\SireService;

beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('products');
    TestBootstrapHelper::ensurePluginInstalled('accounts');
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    TestBootstrapHelper::ensurePluginInstalled('protectores');
    TestBootstrapHelper::ensurePluginInstalled('peru');
});

afterEach(function (): void {
    Storage::disk('local')->deleteDirectory('peru/sire/20999888777');
    Storage::disk('local')->deleteDirectory('peru/sire/20999888778');

    Move::query()
        ->where('company_id', 1)
        ->whereIn('reference', ['F001-1', 'F001-2', 'F001-9', 'F008-00000001', 'F008-12'])
        ->whereDate('invoice_date', '2026-11-09')
        ->delete();

    CompanyProfile::query()->whereIn('ruc', ['20999888777', '20999888778'])->delete();
});

function crearZipSire(string $ruc, string $periodo, string $kind, array $filas): void
{
    $lineas = [
        'Fecha de Emision|Tipo CP Doc|Serie del CDP|Nro CP o Doc Nro Inicial Rango|Nro Doc Identidad|Apellidos Nombres Razon Social|Total CP|Moneda|Est Comp|Car Sunat',
    ];

    foreach ($filas as $fila) {
        $lineas[] = implode('|', $fila);
    }

    $zipPath = sys_get_temp_dir().'/sire-test-'.uniqid().'.zip';
    $zip = new ZipArchive;
    $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('reporte.txt', implode("\r\n", $lineas));
    $zip->close();

    $destino = 'peru/sire/'.$ruc.'/'.now()->format('Ymd_His').'-'.$periodo.'-'.$kind.'.zip';
    Storage::disk('local')->put($destino, (string) file_get_contents($zipPath));
    @unlink($zipPath);
}

function perfilSire(string $ruc): CompanyProfile
{
    return CompanyProfile::query()->updateOrCreate(
        ['company_id' => 1],
        ['ruc' => $ruc, 'legal_name' => 'EMPRESA DE PRUEBA'],
    );
}

function movimientoSire(string $name, float $total, string $moveType = 'out_invoice'): Move
{
    $journal = Journal::query()
        ->where('company_id', 1)
        ->where('type', $moveType === 'in_invoice' ? 'purchase' : 'sale')
        ->first();

    $move = new Move;
    $move->company_id = 1;
    $move->creator_id = 1;
    $move->journal_id = $journal?->id;
    $move->currency_id = $journal?->currency_id ?? 156;
    $move->move_type = $moveType;
    $move->state = 'draft';
    $move->name = $name;
    $move->reference = $name;
    $move->invoice_date = '2026-11-09';
    $move->date = '2026-11-09';
    $move->amount_total = $total;
    Move::withoutEvents(fn () => $move->save());

    return $move;
}

it('concilia RVIE por numero exacto y reporta faltantes y diferencias', function (): void {
    $perfil = perfilSire('20999888777');
    crearZipSire($perfil->ruc, '202611', 'rvie-archivo', [
        ['09/11/2026', '01', 'F001', '1', '20111111111', 'CLIENTE UNO', '118.00', 'PEN', '1', '0'],
        ['09/11/2026', '01', 'F001', '2', '20111111112', 'CLIENTE DOS', '50.00', 'PEN', '1', '0'],
        ['09/11/2026', '01', 'F001', '3', '20111111113', 'CLIENTE TRES', '30.00', 'PEN', '1', '0'],
    ]);
    movimientoSire('F001-1', 118.0);
    movimientoSire('F001-2', 60.0);
    movimientoSire('F001-9', 20.0);

    $resultado = app(SireService::class)->reconciliarRvie($perfil, '202611');
    $report = $resultado['report'];

    expect($report['total_sunat'])->toBe(3)
        ->and($report['total_erp'])->toBe(3)
        ->and($report['coinciden'])->toBe(1)
        ->and($report['faltan_en_erp'])->toHaveCount(1)
        ->and($report['faltan_en_erp'][0]['numero_completo'])->toBe('F001-3')
        ->and($report['faltan_en_sunat'])->toHaveCount(1)
        ->and($report['faltan_en_sunat'][0]['erp_name'])->toBe('F001-9')
        ->and($report['monto_diferente'])->toHaveCount(1)
        ->and($report['monto_diferente'][0]['erp_name'])->toBe('F001-2')
        ->and($report['monto_diferente'][0]['diferencia'])->toBe(10.0)
        ->and(Storage::disk('local')->exists($resultado['path']))->toBeTrue();
});

it('concilia RCE reconociendo numeros con y sin ceros a la izquierda', function (): void {
    $perfil = perfilSire('20999888778');
    crearZipSire($perfil->ruc, '202611', 'rce-archivo', [
        ['09/11/2026', '01', 'F008', '1', '20111111111', 'PROVEEDOR UNO', '118.00', 'PEN', '1', '0'],
        ['09/11/2026', '01', 'F008', '12', '20111111112', 'PROVEEDOR DOS', '20.00', 'PEN', '1', '0'],
    ]);
    movimientoSire('F008-00000001', 118.0, 'in_invoice');
    movimientoSire('F008-12', 20.0, 'in_invoice');

    $resultado = app(SireService::class)->reconciliarRce($perfil, '202611');
    $report = $resultado['report'];

    expect($report['tipo'])->toBe('RCE')
        ->and($report['total_sunat'])->toBe(2)
        ->and($report['total_erp'])->toBe(2)
        ->and($report['coinciden'])->toBe(2)
        ->and($report['faltan_en_erp'])->toBe([])
        ->and($report['faltan_en_sunat'])->toBe([])
        ->and($report['monto_diferente'])->toBe([])
        ->and(Storage::disk('local')->exists($resultado['path']))->toBeTrue();
});
