<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Webkul\Peru\Services\RegistroCompraService;

return new class extends Migration
{
    /**
     * Las compras registradas antes usaban el correlativo interno (BILL/...) como número y la
     * referencia sin ceros. Pasan al número del comprobante SUNAT (F008-00005526) para que coincida con SUNAT.
     */
    public function up(): void
    {
        DB::table('accounts_account_moves')
            ->whereIn('move_type', ['in_invoice', 'in_refund'])
            ->whereIn('invoice_origin', ['Comprobante escaneado', 'Compra histórica (sin stock)', 'Registro rápido'])
            ->where('name', 'like', 'BILL/%')
            ->whereNotNull('reference')
            ->orderBy('id')
            ->get(['id', 'reference'])
            ->each(function (object $move): void {
                $numero = RegistroCompraService::numeroSunat(RegistroCompraService::normalizarReferencia($move->reference));

                if (blank($numero)) {
                    return;
                }

                DB::table('accounts_account_moves')->where('id', $move->id)->update([
                    'name'      => $numero,
                    'reference' => $numero,
                ]);
            });
    }

    /**
     * No se revierte: el correlativo BILL/... anterior no se guardó en ningún otro campo.
     */
    public function down(): void {}
};
