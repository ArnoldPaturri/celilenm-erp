<?php

namespace Webkul\Support\Support;

/**
 * Única regla de acceso para superficies administrativas y de configuración
 * (páginas de Perú, empresa, compras, stock y cierre de caja).
 */
class AccesoAdministrador
{
    public const ROL_ADMIN = 'Admin';

    public static function permitido(): bool
    {
        $usuario = auth()->user();

        return $usuario !== null
            && $usuario->hasAnyRole([self::ROL_ADMIN, config('filament-shield.super_admin.name')]);
    }
}
