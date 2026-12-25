<?php

namespace Webkul\Peru\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Webkul\Account\Models\Account;
use Webkul\Account\Models\Journal;
use Webkul\Account\Models\Move;
use Webkul\Account\Models\MoveLine;
use Webkul\Account\Models\Partner;
use Webkul\Account\Models\Tax;
use Webkul\Peru\Models\ComprobanteCompra;
use Webkul\Product\Models\Product;
use Webkul\Protectores\Services\AliasService;
use Webkul\Support\Models\Company;

/**
 * Convierte un comprobante revisado en la factura de proveedor del ERP:
 * separa subtotal e IGV, evita duplicados, adjunta el archivo y, si la
 * compra no es histórica, ingresa el stock al costo neto.
 */
class RegistroCompraService
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function registrar(ComprobanteCompra $comprobante, array $datos): Move
    {
        $lineas = $datos['lineas'] ?? [];
        if (! $lineas) {
            throw new RuntimeException('El comprobante no tiene líneas.');
        }

        $companyId = $comprobante->company_id ?: Auth::user()?->default_company_id;
        if (! $companyId) {
            throw new RuntimeException('El comprobante no tiene empresa asignada.');
        }

        $journal = Journal::query()->where('company_id', $companyId)->where('type', 'purchase')->first();
        $cuentaGasto = Account::query()
            ->where('id', $journal?->default_account_id)
            ->where(owned_by_company($companyId))
            ->first()
            ?? Account::query()
                ->where('account_type', 'expense')
                ->where(owned_by_company($companyId))
                ->orderBy('code')
                ->first();
        $partner = Partner::query()->findOrFail($datos['partner_id']);
        $cuentaPorPagar = Account::query()
            ->where('id', $partner->property_account_payable_id)
            ->where(owned_by_company($companyId))
            ->first()
            ?? Account::query()
                ->where('account_type', 'liability_payable')
                ->where(owned_by_company($companyId))
                ->orderBy('code')
                ->first();

        if (! $journal || ! $cuentaGasto || ! $cuentaPorPagar) {
            throw new RuntimeException('Falta configuración contable (diario de compras o cuentas).');
        }

        $moneda = $journal->currency_id ?: Company::query()->whereKey($companyId)->value('currency_id');
        $referencia = self::normalizarReferencia($datos['ref'] ?? null);
        $ingresaStock = (bool) ($datos['ingresa_stock'] ?? true);
        $distribucion = $this->distribuirImpuesto($lineas, $datos['subtotal'] ?? null, $datos['igv'] ?? null);
        [$impuesto, $cuentaIgv] = $distribucion['igv'] > 0
            ? $this->impuestoCompra($companyId)
            : [null, null];

        return DB::transaction(function () use ($comprobante, $datos, $distribucion, $referencia, $ingresaStock, $impuesto, $cuentaIgv, $companyId, $journal, $cuentaGasto, $cuentaPorPagar, $partner, $moneda): Move {
            $bloqueado = ComprobanteCompra::query()->whereKey($comprobante->id)->lockForUpdate()->firstOrFail();

            if ($bloqueado->status === ComprobanteCompra::CONFIRMADO) {
                throw new RuntimeException("Este comprobante ya fue registrado en la compra #{$bloqueado->move_id}. No lo confirmes otra vez.");
            }

            Partner::query()->whereKey($partner->id)->lockForUpdate()->first();

            $numeroSunat = self::numeroSunat($referencia);

            $yaRegistrada = Move::query()
                ->where('company_id', $companyId)
                ->where('partner_id', $partner->id)
                ->whereIn('reference', array_unique([$numeroSunat, $referencia]))
                ->whereIn('move_type', ['in_invoice', 'in_refund'])
                ->where('amount_total', $distribucion['total'])
                ->exists();

            if ($yaRegistrada) {
                throw new RuntimeException("Esta compra ({$referencia}) ya está registrada para este proveedor por el mismo total. Revisa antes de duplicarla.");
            }

            $move = new Move;
            $move->move_type = 'in_invoice';
            $move->state = 'draft';
            $move->company_id = $companyId;
            $move->journal_id = $journal->id;
            $move->partner_id = $partner->id;
            $move->currency_id = $moneda;
            $move->invoice_date = $datos['invoice_date'];
            $move->invoice_date_due = $datos['invoice_date'];
            $move->date = $datos['invoice_date'];
            $move->name = $numeroSunat;
            $move->reference = $numeroSunat;
            $move->invoice_origin = $datos['origen'] ?? ($ingresaStock ? 'Comprobante escaneado' : 'Compra histórica (sin stock)');
            $move->save();

            foreach ($distribucion['lineas'] as $linea) {
                $tieneProducto = filled($linea['producto_id'] ?? null);

                if (! $tieneProducto && $ingresaStock) {
                    throw new RuntimeException('Para ingresar stock, todas las líneas deben tener un producto.');
                }

                $producto = $tieneProducto ? Product::query()->findOrFail($linea['producto_id']) : null;
                $descripcion = trim((string) ($linea['descripcion'] ?? ''));
                $cantidad = (float) $linea['cantidad'];
                $importeNeto = (float) $linea['neto'];
                $precioNetoUnitario = $cantidad > 0 ? $importeNeto / $cantidad : 0.0;

                MoveLine::query()->create([
                    'move_id'         => $move->id,
                    'company_id'      => $companyId,
                    'journal_id'      => $journal->id,
                    'partner_id'      => $partner->id,
                    'account_id'      => $cuentaGasto->id,
                    'currency_id'     => $moneda,
                    'product_id'      => $producto?->id,
                    'name'            => $producto?->name ?: ($descripcion !== '' ? $descripcion : ($referencia ?? 'Compra')),
                    'display_type'    => 'product',
                    'quantity'        => $cantidad,
                    'price_unit'      => $precioNetoUnitario,
                    'price_subtotal'  => $importeNeto,
                    'price_total'     => $importeNeto,
                    'debit'           => $importeNeto,
                    'credit'          => 0,
                    'balance'         => $importeNeto,
                    'amount_currency' => $importeNeto,
                    'tax_base_amount' => $importeNeto,
                ]);

                if ($producto && (filled($linea['codigo_proveedor'] ?? null) || filled($linea['descripcion'] ?? null))) {
                    app(AliasService::class)->recordar($partner->id, $linea['codigo_proveedor'] ?? null, $linea['descripcion'] ?? null, $producto->id);
                }
            }

            $total = (float) $distribucion['total'];
            $subtotal = (float) $distribucion['subtotal'];
            $igv = (float) $distribucion['igv'];

            if ($igv > 0 && $impuesto && $cuentaIgv) {
                MoveLine::query()->create([
                    'move_id'         => $move->id,
                    'company_id'      => $companyId,
                    'journal_id'      => $journal->id,
                    'partner_id'      => $partner->id,
                    'account_id'      => $cuentaIgv->id,
                    'currency_id'     => $moneda,
                    'name'            => $impuesto->name,
                    'display_type'    => 'tax',
                    'tax_line_id'     => $impuesto->id,
                    'tax_group_id'    => $impuesto->tax_group_id,
                    'group_tax_id'    => $impuesto->tax_group_id,
                    'quantity'        => 1,
                    'price_unit'      => $igv,
                    'price_subtotal'  => $igv,
                    'price_total'     => $igv,
                    'debit'           => $igv,
                    'credit'          => 0,
                    'balance'         => $igv,
                    'amount_currency' => $igv,
                    'tax_base_amount' => $subtotal,
                ]);
            }

            MoveLine::query()->create([
                'move_id'                  => $move->id,
                'company_id'               => $companyId,
                'journal_id'               => $journal->id,
                'partner_id'               => $partner->id,
                'account_id'               => $cuentaPorPagar->id,
                'currency_id'              => $moneda,
                'name'                     => $referencia,
                'display_type'             => 'payment_term',
                'quantity'                 => 1,
                'price_unit'               => -$total,
                'price_subtotal'           => -$total,
                'price_total'              => -$total,
                'debit'                    => 0,
                'credit'                   => $total,
                'balance'                  => -$total,
                'amount_currency'          => -$total,
                'amount_residual'          => $total,
                'amount_residual_currency' => $total,
            ]);

            $move->amount_untaxed = $subtotal;
            $move->amount_tax = $igv;
            $move->amount_total = $total;
            $move->amount_residual = $total;
            $move->save();

            if ($ingresaStock) {
                app(RecepcionCompraService::class)->registrar($move, collect($distribucion['lineas'])->map(fn (array $l): array => [
                    'product_id' => (int) $l['producto_id'],
                    'cantidad'   => (float) $l['cantidad'],
                    'precio'     => (float) $l['precio_neto_unitario'],
                ])->all());
            }

            $this->adjuntar($move, $bloqueado);

            $bloqueado->update([
                'status'        => ComprobanteCompra::CONFIRMADO,
                'ingresa_stock' => $ingresaStock,
                'move_id'       => $move->id,
            ]);

            return $move;
        });
    }

    /**
     * Número tal como lo imprime SUNAT en el comprobante: serie y número de 8 dígitos (F008-00005526).
     */
    public static function numeroSunat(?string $referencia): ?string
    {
        if ($referencia !== null && preg_match('/^([A-Z0-9]+)-(\d+)$/', $referencia, $m)) {
            return $m[1].'-'.str_pad($m[2], 8, '0', STR_PAD_LEFT);
        }

        return $referencia;
    }

    public static function normalizarReferencia(mixed $valor): ?string
    {
        $texto = strtoupper(trim((string) ($valor ?? '')));
        if ($texto === '') {
            return null;
        }

        if (preg_match('/^([A-Z]+)(\d+)-0*(\d+)$/', $texto, $m)) {
            $serie = $m[1].str_pad($m[2], max(0, 4 - strlen($m[1])), '0', STR_PAD_LEFT);

            return $serie.'-'.(int) $m[3];
        }

        if (preg_match('/^([A-Z0-9]+)-0*(\d+)$/', $texto, $m)) {
            return $m[1].'-'.(int) $m[2];
        }

        return $texto;
    }

    /**
     * Separa el precio mostrado (con IGV) en neto e impuesto por línea.
     * Si la factura trae subtotal/IGV impresos, se respeta ese subtotal ajustando la línea mayor.
     *
     * @param  array<int, array<string, mixed>>  $lineas
     * @return array{subtotal: float, igv: float, total: float, lineas: array<int, array<string, mixed>>}
     */
    private function distribuirImpuesto(array $lineas, mixed $subtotalManual, mixed $igvManual): array
    {
        $tasa = (float) config('peru.igv_tasa', 0.18);
        $calculadas = [];
        $totalBruto = 0.0;

        foreach ($lineas as $linea) {
            $cantidad = (float) ($linea['cantidad'] ?? 0);
            $bruto = round($cantidad * (float) ($linea['precio_unitario'] ?? 0), 2);
            $neto = round($bruto / (1 + $tasa), 2);
            $totalBruto += $bruto;

            $calculadas[] = $linea + [
                'bruto'                => $bruto,
                'neto'                 => $neto,
                'impuesto'             => round($bruto - $neto, 2),
                'precio_neto_unitario' => $cantidad > 0 ? $neto / $cantidad : 0.0,
            ];
        }

        $netoTotal = round(array_sum(array_column($calculadas, 'neto')), 2);
        $subtotal = filled($subtotalManual) ? round((float) $subtotalManual, 2) : $netoTotal;
        $diferencia = round($subtotal - $netoTotal, 2);

        if ($diferencia !== 0.0 && $calculadas) {
            $indiceMayor = (int) collect($calculadas)->pluck('bruto')->search(collect($calculadas)->pluck('bruto')->max());
            $calculadas[$indiceMayor]['neto'] = round($calculadas[$indiceMayor]['neto'] + $diferencia, 2);
            $calculadas[$indiceMayor]['impuesto'] = round($calculadas[$indiceMayor]['bruto'] - $calculadas[$indiceMayor]['neto'], 2);
            $calculadas[$indiceMayor]['precio_neto_unitario'] = ((float) $calculadas[$indiceMayor]['cantidad'] ?? 0) > 0
                ? $calculadas[$indiceMayor]['neto'] / (float) $calculadas[$indiceMayor]['cantidad']
                : 0.0;
            $netoTotal = $subtotal;
        }

        $igv = filled($igvManual) ? round((float) $igvManual, 2) : round($totalBruto - $netoTotal, 2);

        if (abs(($netoTotal + $igv) - $totalBruto) > 0.05) {
            throw new RuntimeException('Subtotal + IGV no coincide con el total de las líneas. Revisa los montos ingresados.');
        }

        return [
            'subtotal' => $netoTotal,
            'igv'      => $igv,
            'total'    => round($totalBruto, 2),
            'lineas'   => $calculadas,
        ];
    }

    /**
     * Impuesto de compra y su cuenta contable (partición de la factura, o cuenta IGV del plan).
     *
     * @return array{0: Tax|null, 1: Account|null}
     */
    private function impuestoCompra(int $companyId): array
    {
        $tax = Tax::query()
            ->where('company_id', $companyId)
            ->where('name', 'IGV 18% (Compra)')
            ->first()
            ?? Tax::query()
                ->where('company_id', $companyId)
                ->where('amount', 18)
                ->first();

        $cuenta = $tax?->invoiceRepartitionLines()
            ->where('repartition_type', 'tax')
            ->with('account')
            ->first()?->account
            ?? Account::query()
                ->where('code', '2105')
                ->where(owned_by_company($companyId))
                ->first()
            ?? Account::query()
                ->where('name', 'like', '%IGV%')
                ->where(owned_by_company($companyId))
                ->orderBy('code')
                ->first();

        if (! $tax || ! $cuenta) {
            throw new RuntimeException('Falta configurar el impuesto IGV de compra o su cuenta contable.');
        }

        return [$tax, $cuenta];
    }

    private function adjuntar(Move $move, ComprobanteCompra $comprobante): void
    {
        $disco = Storage::disk('local');
        if (blank($comprobante->file_path) || ! $disco->exists($comprobante->file_path)) {
            return;
        }

        // Copia propia: si se borra el adjunto de la factura no debe perderse el comprobante original.
        $rutaAdjunto = 'peru/adjuntos/compras/'.Str::uuid().'-'.basename($comprobante->file_path);
        $disco->copy($comprobante->file_path, $rutaAdjunto);

        $move->attachments()->create([
            'company_id'         => $move->company_id,
            'creator_id'         => Auth::id(),
            'file_size'          => $disco->size($rutaAdjunto),
            'name'               => $comprobante->original_name,
            'file_path'          => $rutaAdjunto,
            'original_file_name' => $comprobante->original_name,
            'mime_type'          => $comprobante->mime_type ?: 'application/octet-stream',
        ]);
    }
}
