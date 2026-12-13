<?php

namespace Webkul\Protectores\Services;

use Illuminate\Support\Collection;
use Webkul\Protectores\Catalogo\Catalogo;
use Webkul\Protectores\Models\Ficha;

class DuplicadosService
{
    private const UMBRAL = 35;

    /**
     * Busca productos que podrÃ­an ser el mismo aunque tengan nombres distintos.
     * Devuelve los motivos para que la persona decida (nunca une ni borra por su cuenta).
     *
     * @param  array<string, mixed>  $datos
     * @return Collection<int, array<string, mixed>>
     */
    public function buscar(array $datos): Collection
    {
        if (blank($datos['categoria'] ?? null)) {
            return collect();
        }

        $tokens = $this->tokens($datos['descripcion'] ?? $this->textoBase($datos));
        $equipos = array_map('intval', $datos['equipos'] ?? []);
        $marca = $this->normalizar($datos['marca'] ?? '');
        $material = $datos['material'] ?? null;

        return Ficha::query()
            ->with(['producto.modelosCompatibles', 'producto.materialesProtector'])
            ->where('categoria', $datos['categoria'])
            ->get()
            ->map(function (Ficha $ficha) use ($tokens, $equipos, $marca, $material): array {
                $motivos = [];
                $score = 0;

                $equiposFicha = $ficha->producto->modelosCompatibles->pluck('id')->map(fn ($id) => (int) $id)->all();
                if ($equipos && $equiposFicha && array_intersect($equipos, $equiposFicha)) {
                    $score += 40;
                    $motivos[] = 'Mismo equipo compatible';
                }

                if ($marca !== '' && $marca === $this->normalizar($ficha->marca)) {
                    $score += 25;
                    $motivos[] = 'Misma marca';
                }

                $materialFicha = $ficha->producto->materialesProtector->first()?->id;
                if ($material && $materialFicha && (int) $material === (int) $materialFicha) {
                    $score += 15;
                    $motivos[] = 'Mismo material';
                }

                $similitud = $this->similitud($tokens, $this->tokens($ficha->producto->name));
                if ($similitud >= 0.3) {
                    $score += (int) round($similitud * 30);
                    $motivos[] = 'Nombre parecido';
                }

                return [
                    'ficha_id'   => $ficha->id,
                    'product_id' => $ficha->product_id,
                    'nombre'     => $ficha->producto->name,
                    'estado'     => $ficha->estado,
                    'score'      => $score,
                    'motivos'    => $motivos,
                ];
            })
            ->filter(fn (array $c): bool => $c['score'] >= self::UMBRAL)
            ->sortByDesc('score')
            ->values();
    }

    /**
     * Productos aprobados que más se parecen a un texto libre (de una factura, por ejemplo).
     *
     * @return array<int, array{product_id: int, nombre: string, score: float}>
     */
    public function candidatosPorTexto(string $texto, int $limite = 8): array
    {
        $tokens = $this->tokens($texto);
        if (! $tokens) {
            return [];
        }

        return Ficha::query()
            ->with('producto')
            ->where('estado', Ficha::APROBADO)
            ->get()
            ->map(fn (Ficha $ficha): array => [
                'product_id' => $ficha->product_id,
                'nombre'     => $ficha->producto->name,
                'score'      => round($this->similitud($tokens, $this->tokens($ficha->producto->name.' '.$ficha->marca)), 2),
            ])
            ->filter(fn (array $c): bool => $c['score'] > 0)
            ->sortByDesc('score')
            ->take($limite)
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function textoBase(array $datos): string
    {
        $atributos = collect($datos['atributos'] ?? [])->filter()->implode(' ');

        return trim(($datos['producto'] ?? '').' '.($datos['marca'] ?? '').' '.$atributos);
    }

    /**
     * @return array<int, string>
     */
    public function tokens(?string $texto): array
    {
        $sinonimos = Catalogo::sinonimos();
        $ignorar = Catalogo::ignorar();

        $palabras = collect(preg_split('/[^a-z0-9]+/', $this->normalizar($texto ?? '')))
            ->filter(fn (string $p): bool => $p !== '' && ! in_array($p, $ignorar, true))
            ->map(fn (string $p): string => $sinonimos[$p] ?? $p);

        return $palabras->unique()->values()->all();
    }

    /**
     * Ãndice de Jaccard entre dos listas de palabras (0 a 1).
     *
     * @param  array<int, string>  $a
     * @param  array<int, string>  $b
     */
    private function similitud(array $a, array $b): float
    {
        if (! $a || ! $b) {
            return 0.0;
        }

        $interseccion = count(array_intersect($a, $b));
        $union = count(array_unique(array_merge($a, $b)));

        return $union ? $interseccion / $union : 0.0;
    }

    private function normalizar(?string $texto): string
    {
        $texto = mb_strtolower((string) $texto, 'UTF-8');

        return strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'ü' => 'u']);
    }
}
