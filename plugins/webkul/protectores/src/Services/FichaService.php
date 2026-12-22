<?php

namespace Webkul\Protectores\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Webkul\Account\Models\Tax;
use Webkul\Product\Enums\ProductType;
use Webkul\Product\Models\Category;
use Webkul\Product\Models\Product;
use Webkul\Protectores\Catalogo\Catalogo;
use Webkul\Protectores\Models\Adicional;
use Webkul\Protectores\Models\Ficha;
use Webkul\Protectores\Models\Material;
use Webkul\Protectores\Models\ModeloEquipo;
use Webkul\Protectores\Support\TextoCatalogo;
use Webkul\Support\Models\UOM;

class FichaService
{
    /**
     * @param  array<string, mixed>  $datos
     * @return array<int, string> Nombres de los campos que faltan.
     */
    public function faltantes(array $datos): array
    {
        $faltan = [];

        foreach (['marca' => 'Marca', 'precio_compra' => 'Precio de compra (con IGV)', 'precio_venta' => 'Precio de venta'] as $clave => $nombre) {
            if (blank($datos[$clave] ?? null)) {
                $faltan[] = $nombre;
            }
        }

        if (blank($datos['producto'] ?? $datos['atributos']['producto'] ?? null)) {
            $faltan[] = 'Producto';
        }

        if (Catalogo::categoria($datos['categoria'] ?? '') === null) {
            $faltan[] = 'Categoría';

            return $faltan;
        }

        foreach (Catalogo::campos($datos['categoria']) as $clave => $campo) {
            if (($campo['requerido'] ?? false) && blank($this->valorCampo($datos, $clave, $campo))) {
                $faltan[] = $campo['nombre'];
            }
        }

        return $faltan;
    }

    /**
     * Crea el producto como BORRADOR: no se vende, no está en POS y no suma stock hasta aprobarlo.
     *
     * @param  array<string, mixed>  $datos
     */
    public function crearBorrador(array $datos, string $origen = 'manual'): Ficha
    {
        $faltan = $this->faltantes($datos);
        if ($faltan) {
            throw new RuntimeException('Faltan datos obligatorios: '.implode(', ', $faltan).'.');
        }

        // El precio de compra se pide con IGV (como la factura); el costo de inventario va neto.
        $precioConIgv = (float) $datos['precio_compra'];
        $tasa = (float) config('peru.igv_tasa', 0.18);
        $costoNeto = round($precioConIgv / (1 + $tasa), 2);

        $producto = Product::create([
            'name'             => $this->nombreSugerido($datos),
            'reference'        => 'TDA-'.Str::upper(Str::random(6)),
            'type'             => ProductType::GOODS,
            'cost'             => $costoNeto,
            'price'            => (float) $datos['precio_venta'],
            'uom_id'           => $this->unidad(),
            'uom_po_id'        => $this->unidad(),
            'category_id'      => $this->categoriaProducto(),
            'company_id'       => Auth::user()?->default_company_id,
            'creator_id'       => Auth::id(),
            'sales_ok'         => false,
            'purchase_ok'      => true,
            'available_in_pos' => false,
            'is_storable'      => false,
        ]);

        $this->sincronizarRelaciones($producto, $datos);

        return Ficha::create([
            'product_id' => $producto->id,
            'categoria'  => $datos['categoria'],
            'marca'      => $this->normalizarMarca((string) $datos['marca']),
            'atributos'  => $this->atributosDe($datos),
            'estado'     => Ficha::BORRADOR,
            'origen'     => $origen,
        ]);
    }

    /**
     * Solo al aprobar el producto pasa a venta, POS y stock.
     */
    public function aprobar(Ficha $ficha): Ficha
    {
        $faltan = $this->faltantes($this->datosDeFicha($ficha));
        if ($faltan) {
            throw new RuntimeException('No se puede aprobar. Faltan: '.implode(', ', $faltan).'.');
        }

        $ficha->producto->update([
            'sales_ok'         => true,
            'available_in_pos' => true,
            'is_storable'      => true,
        ]);

        $this->sincronizarImpuesto($ficha->producto);

        $ficha->update([
            'estado'       => Ficha::APROBADO,
            'aprobado_por' => Auth::id(),
            'aprobado_at'  => now(),
        ]);

        return $ficha;
    }

    /**
     * Alta rápida desde una línea de compra: no exige todos los campos del catálogo,
     * porque la factura del proveedor no siempre los trae. El producto queda aprobado
     * para venderlo de inmediato y se completa después si hace falta.
     *
     * @param  array<string, mixed>  $datos
     */
    public function crearAprobadoDesdeCompra(array $datos): Ficha
    {
        $faltan = [];

        foreach (['categoria' => 'Categoría', 'producto' => 'Producto', 'marca' => 'Marca', 'precio_compra' => 'Precio de compra', 'precio_venta' => 'Precio de venta'] as $clave => $nombre) {
            if (blank($datos[$clave] ?? null)) {
                $faltan[] = $nombre;
            }
        }

        if (Catalogo::categoria((string) ($datos['categoria'] ?? '')) === null) {
            $faltan[] = 'Categoría';
        }

        if ($faltan) {
            throw new RuntimeException('Faltan datos: '.implode(', ', $faltan).'.');
        }

        $tasa = (float) config('peru.igv_tasa', 0.18);
        $costoNeto = round((float) $datos['precio_compra'] / (1 + $tasa), 2);

        $partes = [
            TextoCatalogo::normalizar((string) $datos['producto']),
            $this->normalizarMarca((string) $datos['marca']),
        ];

        if (filled($datos['detalle'] ?? null)) {
            $partes[] = TextoCatalogo::normalizar((string) $datos['detalle']);
        }

        $atributos = [
            'producto'              => TextoCatalogo::normalizar((string) $datos['producto']),
            'precio_compra_con_igv' => (float) $datos['precio_compra'],
        ];

        if (filled($datos['detalle'] ?? null)) {
            $atributos['detalle'] = TextoCatalogo::normalizar((string) $datos['detalle']);
        }

        return DB::transaction(function () use ($datos, $partes, $costoNeto, $atributos): Ficha {
            $producto = Product::create([
                'name'             => TextoCatalogo::normalizar(implode(' · ', $partes)),
                'reference'        => 'TDA-'.Str::upper(Str::random(6)),
                'type'             => ProductType::GOODS,
                'cost'             => $costoNeto,
                'price'            => (float) $datos['precio_venta'],
                'uom_id'           => $this->unidad(),
                'uom_po_id'        => $this->unidad(),
                'category_id'      => $this->categoriaProducto(),
                'company_id'       => Auth::user()?->default_company_id,
                'creator_id'       => Auth::id(),
                'sales_ok'         => true,
                'purchase_ok'      => true,
                'available_in_pos' => true,
                'is_storable'      => true,
            ]);

            $ficha = Ficha::create([
                'product_id'   => $producto->id,
                'categoria'    => $datos['categoria'],
                'marca'        => $this->normalizarMarca((string) $datos['marca']),
                'atributos'    => $atributos,
                'estado'       => Ficha::APROBADO,
                'origen'       => $datos['origen'] ?? 'compra',
                'aprobado_por' => Auth::id(),
                'aprobado_at'  => now(),
            ]);

            $this->sincronizarImpuesto($producto);

            return $ficha;
        });
    }

    /**
     * Los precios de la tienda ya incluyen IGV: el producto lleva el impuesto de venta
     * para que el POS separe la base y el impuesto en la boleta.
     */
    private function sincronizarImpuesto(Product $producto): void
    {
        $impuesto = Tax::query()
            ->where('company_id', $producto->company_id)
            ->where('type_tax_use', 'sale')
            ->where('amount', 18)
            ->where('name', 'like', 'IGV%')
            ->orderBy('id')
            ->first();

        if (! $impuesto) {
            return;
        }

        $producto->productTaxes()->syncWithoutDetaching([$impuesto->id]);
    }

    /**
     * Une un borrador duplicado con un producto que ya existe: el borrador se descarta.
     * Solo se permite con borradores, que nunca se han vendido ni tienen stock.
     */
    public function unir(Ficha $borrador, Product $destino): void
    {
        DB::transaction(function () use ($borrador, $destino): void {
            if ($borrador->estaAprobado()) {
                throw new RuntimeException('Solo se pueden unir borradores. Un producto aprobado no se borra.');
            }

            if ($borrador->product_id === $destino->id) {
                throw new RuntimeException('No puedes unir un producto consigo mismo.');
            }

            if (! Ficha::query()->where('product_id', $destino->id)->where('estado', Ficha::APROBADO)->exists()) {
                throw new RuntimeException('Solo puedes unir con un producto ya aprobado.');
            }

            $producto = $borrador->producto;
            $borrador->delete();
            $producto->delete();
        });
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function nombreSugerido(array $datos): string
    {
        $tipoProducto = trim((string) ($datos['producto'] ?? $datos['atributos']['producto'] ?? ''));
        $partes = [filled($tipoProducto) ? $tipoProducto : (Catalogo::categoria($datos['categoria'] ?? '')['nombre'] ?? 'Producto')];

        if (filled($datos['marca'] ?? null)) {
            $partes[] = $this->normalizarMarca((string) $datos['marca']);
        }

        $equipos = $this->nombresEquipos($datos['equipos'] ?? []);
        if ($equipos) {
            $partes[] = implode(', ', $equipos);
        }

        if (filled($datos['material'] ?? null)) {
            $material = Material::query()->find($datos['material']);
            if ($material) {
                $partes[] = $material->nombre;
            }
        }

        foreach ((array) ($datos['adicionales'] ?? []) as $adicionalId) {
            $adicional = Adicional::query()->find($adicionalId);
            if ($adicional) {
                $partes[] = $adicional->nombre;
            }
        }

        $ordenAtributos = ['tamano_pantalla', 'modelo', 'codigo_modelo', 'presentacion', 'color_tinta', 'capacidad', 'conector_a', 'conector_b', 'conector', 'conexion', 'cobertura', 'compatibilidad', 'puertos', 'interfaz', 'potencia', 'longitud', 'color'];
        foreach ($ordenAtributos as $clave) {
            $valor = $datos['atributos'][$clave] ?? null;
            if (filled($valor)) {
                $partes[] = $valor;
            }
        }

        return TextoCatalogo::normalizar(implode(' · ', $partes));
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function sincronizarRelaciones(Product $producto, array $datos): void
    {
        $campos = Catalogo::campos($datos['categoria'] ?? '');

        if (isset($campos['equipos'])) {
            $producto->modelosCompatibles()->sync($datos['equipos'] ?? []);
        }

        if (isset($campos['material'])) {
            $producto->materialesProtector()->sync(filled($datos['material'] ?? null) ? [$datos['material']] : []);
        }

        if (isset($campos['adicionales'])) {
            $producto->adicionalesProtector()->sync($datos['adicionales'] ?? []);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function datosDeFicha(Ficha $ficha): array
    {
        $producto = $ficha->producto;

        return [
            'categoria'     => $ficha->categoria,
            'marca'         => $ficha->marca,
            'producto'      => $ficha->atributos['producto'] ?? null,
            'precio_compra' => $ficha->atributos['precio_compra_con_igv'] ?? $producto->cost,
            'precio_venta'  => $producto->price,
            'equipos'       => $producto->modelosCompatibles()->pluck('protectores_modelos.id')->all(),
            'material'      => $producto->materialesProtector()->value('protectores_materiales.id'),
            'adicionales'   => $producto->adicionalesProtector()->pluck('protectores_adicionales.id')->all(),
            'atributos'     => $ficha->atributos ?? [],
        ];
    }

    public function normalizarMarca(string $marca): string
    {
        $limpia = trim(preg_replace('/\s+/', ' ', $marca) ?? '');
        $clave = strtr(mb_strtoupper($limpia, 'UTF-8'), ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ñ' => 'N']);

        // Todo en mayúsculas: evita duplicados por casing (Samsung / SAMSUNG / samsung).
        return TextoCatalogo::normalizar($limpia);
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function atributosDe(array $datos): array
    {
        $atributos = [];

        foreach (Catalogo::campos($datos['categoria']) as $clave => $campo) {
            if ($campo['tipo'] !== 'relacion' && filled($datos['atributos'][$clave] ?? null)) {
                $valor = $datos['atributos'][$clave];
                $atributos[$clave] = is_string($valor) ? TextoCatalogo::normalizar($valor) : $valor;
            }
        }

        $tipoProducto = trim((string) ($datos['producto'] ?? $datos['atributos']['producto'] ?? ''));
        if (filled($tipoProducto)) {
            $atributos['producto'] = TextoCatalogo::normalizar($tipoProducto);
        }

        if (isset($datos['precio_compra'])) {
            $atributos['precio_compra_con_igv'] = (float) $datos['precio_compra'];
        }

        return $atributos;
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function valorCampo(array $datos, string $clave, array $campo): mixed
    {
        return match ($campo['tipo']) {
            'relacion' => $clave === 'material' ? ($datos['material'] ?? null) : ($datos[$clave] ?? null),
            default    => $datos['atributos'][$clave] ?? null,
        };
    }

    /**
     * @param  array<int, int|string>  $ids
     * @return array<int, string>
     */
    private function nombresEquipos(array $ids): array
    {
        return ModeloEquipo::query()->whereIn('id', $ids)->get()
            ->map(fn (ModeloEquipo $m): string => trim("{$m->marca} {$m->modelo}"))
            ->all();
    }

    private function unidad(): int
    {
        return UOM::query()->where('name', 'Unidades')->value('id')
            ?? UOM::query()->value('id');
    }

    private function categoriaProducto(): int
    {
        return Category::query()->where('name', 'Accesorios de tienda')->value('id')
            ?? Category::query()->create(['name' => 'Accesorios de tienda', 'full_name' => 'Accesorios de tienda'])->id;
    }
}
