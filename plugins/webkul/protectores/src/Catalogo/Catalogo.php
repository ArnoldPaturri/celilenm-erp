<?php

namespace Webkul\Protectores\Catalogo;

class Catalogo
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function categorias(): array
    {
        return self::cargar()['categorias'];
    }

    public static function categoria(string $clave): ?array
    {
        return static::categorias()[$clave] ?? null;
    }

    /**
     * @return array<string, string>
     */
    public static function opcionesCategoria(): array
    {
        return collect(static::categorias())->map(fn (array $c): string => $c['nombre'])->all();
    }

    /**
     * Tipos de producto permitidos para una categoría (lista controlada).
     *
     * @return array<int, string>
     */
    public static function productosPara(string $clave): array
    {
        return static::categoria($clave)['productos'] ?? [];
    }

    /**
     * @return array<string, string>
     */
    public static function opcionesProductosPara(string $clave): array
    {
        $productos = static::productosPara($clave);

        return array_combine($productos, $productos) ?: [];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function campos(string $clave): array
    {
        return static::categoria($clave)['campos'] ?? [];
    }

    /**
     * @return array<string, string>
     */
    public static function sinonimos(): array
    {
        return self::cargar()['sinonimos'];
    }

    /**
     * @return array<int, string>
     */
    public static function ignorar(): array
    {
        return self::cargar()['ignorar'];
    }

    /**
     * @return array<string, mixed>
     */
    private static function cargar(): array
    {
        static $datos = null;

        return $datos ??= require dirname(__DIR__, 2).'/config/catalogo.php';
    }
}
