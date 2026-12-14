<?php

namespace Webkul\Peru\Support;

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
