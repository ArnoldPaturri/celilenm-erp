<?php

namespace Webkul\Peru\Services;

use Illuminate\Support\Facades\Auth;
use RuntimeException;
use Webkul\Account\Models\Move as Factura;
use Webkul\Inventory\Enums\OperationType as TipoOperacion;
use Webkul\Inventory\Facades\Inventory;
use Webkul\Inventory\Models\Location;
use Webkul\Inventory\Models\Operation;
use Webkul\Inventory\Models\OperationType;
use Webkul\Inventory\Models\ProductQuantity;
use Webkul\Inventory\Models\Warehouse;
use Webkul\Product\Models\Product;

/**
 * Convierte una compra confirmada en una recepción de inventario (Proveedores → Existencias),
 * usando el mismo flujo que la pantalla de Recepciones de AureusERP.
 */
class RecepcionCompraService
{
    /**
     * @param  array<int, array{product_id: int, cantidad: float, precio?: float}>  $lineas
     */
    public function registrar(Factura $factura, array $lineas): Operation
    {
        $almacen = Warehouse::query()->where('company_id', $factura->company_id)->first();

        if (! $almacen) {
            throw new RuntimeException('No hay almacén configurado para registrar el stock.');
        }

        $tipo = OperationType::query()
            ->where('type', TipoOperacion::INCOMING)
            ->where('warehouse_id', $almacen->id)
            ->first();

        $origen = Location::query()
            ->where('type', 'supplier')
            ->where(fn ($query) => $query->where('company_id', $factura->company_id)->orWhereNull('company_id'))
            ->orderByRaw('company_id IS NULL')
            ->first();
        $destino = Location::query()
            ->where('warehouse_id', $almacen->id)
            ->where('type', 'internal')
            ->orderByRaw("CASE WHEN name = 'Existencias' THEN 0 ELSE 1 END")
            ->first();

        if (! $tipo || ! $origen || ! $destino) {
            throw new RuntimeException('Falta configurar el tipo de recepción o las ubicaciones del almacén.');
        }

        $stockPrevio = $this->stockPrevio($almacen, $lineas);

        $operacion = Operation::query()->create([
            'operation_type_id'       => $tipo->id,
            'partner_id'              => $factura->partner_id,
            'source_location_id'      => $origen->id,
            'destination_location_id' => $destino->id,
            'origin'                  => $factura->reference ?: $factura->name,
            'company_id'              => $factura->company_id,
            'user_id'                 => Auth::id(),
            'scheduled_at'            => now(),
        ]);

        foreach ($lineas as $linea) {
            $producto = Product::query()->findOrFail($linea['product_id']);
            $cantidad = (float) $linea['cantidad'];

            $operacion->moves()->create([
                'name'                    => $producto->name,
                'product_id'              => $producto->id,
                'product_uom_qty'         => $cantidad,
                'product_qty'             => $cantidad,
                'quantity'                => $cantidad,
                'uom_id'                  => $producto->uom_id,
                'source_location_id'      => $origen->id,
                'destination_location_id' => $destino->id,
                'operation_type_id'       => $tipo->id,
                'warehouse_id'            => $almacen->id,
                'partner_id'              => $factura->partner_id,
                'origin'                  => $operacion->origin,
                'scheduled_at'            => now(),
                'company_id'              => $factura->company_id,
                'creator_id'              => Auth::id(),
            ]);
        }

        Inventory::confirmTransfer($operacion);

        foreach ($operacion->fresh()->moves as $movimiento) {
            $movimiento->lines()->create([
                'qty'                     => $movimiento->product_uom_qty,
                'uom_qty'                 => $movimiento->product_uom_qty,
                'uom_id'                  => $movimiento->uom_id,
                'product_id'              => $movimiento->product_id,
                'operation_id'            => $operacion->id,
                'source_location_id'      => $origen->id,
                'destination_location_id' => $destino->id,
                'is_picked'               => true,
                'scheduled_at'            => now(),
                'company_id'              => $factura->company_id,
                'creator_id'              => Auth::id(),
            ]);

            $movimiento->update(['is_picked' => true]);
        }

        Inventory::completeTransfer($operacion->fresh());

        $this->actualizarCosto($lineas, $stockPrevio);

        return $operacion->fresh();
    }

    /**
     * @param  array<int, array{product_id: int, cantidad: float, precio?: float}>  $lineas
     * @return array<int, float>
     */
    private function stockPrevio(Warehouse $almacen, array $lineas): array
    {
        $productos = collect($lineas)->pluck('product_id')->map(fn ($id): int => (int) $id)->unique()->values();
        if ($productos->isEmpty()) {
            return [];
        }

        $ubicaciones = Location::query()->where('warehouse_id', $almacen->id)->where('type', 'internal')->pluck('id');
        $totales = ProductQuantity::query()
            ->whereIn('product_id', $productos->all())
            ->whereIn('location_id', $ubicaciones)
            ->groupBy('product_id')
            ->selectRaw('product_id, SUM(quantity) as total')
            ->get()
            ->mapWithKeys(fn ($fila): array => [(int) $fila->product_id => (float) $fila->total])
            ->all();

        return $productos->mapWithKeys(fn (int $id): array => [$id => $totales[$id] ?? 0.0])->all();
    }

    /**
     * Costo promedio ponderado: lo que ya hay en almacén + lo que llega, valorado cada uno a su costo.
     *
     * @param  array<int, array{product_id: int, cantidad: float, precio?: float}>  $lineas
     * @param  array<int, float>  $stockPrevio
     */
    private function actualizarCosto(array $lineas, array $stockPrevio): void
    {
        // Si el mismo producto viene en dos líneas, se promedia una sola vez con el total recibido.
        $agrupado = [];
        foreach ($lineas as $linea) {
            if (! isset($linea['precio'])) {
                continue;
            }

            $pid = (int) $linea['product_id'];
            $agrupado[$pid] ??= ['cantidad' => 0.0, 'importe' => 0.0];
            $agrupado[$pid]['cantidad'] += (float) $linea['cantidad'];
            $agrupado[$pid]['importe'] += (float) $linea['cantidad'] * (float) $linea['precio'];
        }

        $productos = Product::query()->whereIn('id', array_keys($agrupado))->get()->keyBy('id');

        foreach ($agrupado as $pid => $valores) {
            $producto = $productos->get($pid) ?? Product::query()->findOrFail($pid);
            $cantidadPrevia = max(0.0, (float) ($stockPrevio[$pid] ?? 0));
            $cantidadNueva = $valores['cantidad'];
            $total = $cantidadPrevia + $cantidadNueva;

            if ($total <= 0) {
                continue;
            }

            $costoPromedio = ($cantidadPrevia * (float) $producto->cost + $valores['importe']) / $total;

            $producto->update(['cost' => round($costoPromedio, 2)]);
        }
    }
}
