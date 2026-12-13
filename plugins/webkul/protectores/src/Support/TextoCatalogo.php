<?php

namespace Webkul\Protectores\Support;

class TextoCatalogo
{
    /**
     * Todo el catálogo trabaja en mayúsculas y sin tildes para que no se duplique
     * por casing (Samsung / SAMSUNG / samsung, Silicón / SILICON).
     */
    public static function normalizar(mixed $valor): string
    {
        $texto = trim(preg_replace('/\s+/', ' ', (string) ($valor ?? '')) ?? '');
        $texto = mb_strtoupper($texto, 'UTF-8');

        return strtr($texto, [
            'Á' => 'A',
            'É' => 'E',
            'Í' => 'I',
            'Ó' => 'O',
            'Ú' => 'U',
            'Ü' => 'U',
            'Ñ' => 'N',
        ]);
    }
}
