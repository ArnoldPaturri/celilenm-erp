<?php

namespace Webkul\Protectores\Services;

use Illuminate\Support\Facades\DB;
use Webkul\Product\Models\Product;

class AliasService
{
    public function __construct(private DuplicadosService $duplicados) {}

    /**
     * Busca cómo este proveedor nombra un producto nuestro. Primero por código del proveedor, luego por descripción.
     */
    public function buscar(?int $partnerId, ?string $codigo, ?string $descripcion): ?Product
    {
        if (! $partnerId) {
            return null;
        }

        $claves = array_filter([
            filled($codigo) ? 'codigo:'.$this->normalizarCodigo($codigo) : null,
            filled($descripcion) ? $this->clave($descripcion) : null,
        ]);

        foreach ($claves as $clave) {
            $productoId = DB::table('protectores_alias_proveedor')
                ->where('partner_id', $partnerId)
                ->where('clave', $clave)
                ->value('product_id');

            if ($productoId) {
                return Product::query()->find($productoId);
            }
        }

        return null;
    }

    /**
     * Guarda (o refuerza) el alias cuando la persona confirma la línea.
     */
    public function recordar(int $partnerId, ?string $codigo, ?string $descripcion, int $productoId): void
    {
        $claves = array_filter([
            filled($codigo) ? 'codigo:'.$this->normalizarCodigo($codigo) : null,
            filled($descripcion) ? $this->clave($descripcion) : null,
        ]);

        if (! $claves) {
            return;
        }

        DB::transaction(function () use ($claves, $partnerId, $productoId): void {
            foreach ($claves as $clave) {
                $existente = DB::table('protectores_alias_proveedor')
                    ->where('partner_id', $partnerId)
                    ->where('clave', $clave)
                    ->lockForUpdate()
                    ->first();

                if ($existente) {
                    DB::table('protectores_alias_proveedor')->where('id', $existente->id)->update([
                        'product_id' => $productoId,
                        'usos'       => DB::raw('usos + 1'),
                        'updated_at' => now(),
                    ]);

                    continue;
                }

                DB::table('protectores_alias_proveedor')->insert([
                    'partner_id' => $partnerId,
                    'clave'      => $clave,
                    'product_id' => $productoId,
                    'usos'       => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function clave(string $descripcion): string
    {
        return implode(' ', $this->duplicados->tokens($descripcion));
    }

    private function normalizarCodigo(string $codigo): string
    {
        return mb_strtolower(preg_replace('/\s+/', '', $codigo) ?? '', 'UTF-8');
    }
}
