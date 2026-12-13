<?php

namespace Webkul\Peru\Enums;

/**
 * Catálogo 7 de SUNAT: tipo de afectación del IGV.
 */
enum IgvAffectationType: string
{
    case GRAVADO = '10';

    case EXONERADO = '20';

    case INAFECTO = '30';

    case EXPORTACION = '40';

    public function label(): string
    {
        return match ($this) {
            self::GRAVADO     => 'Gravado',
            self::EXONERADO   => 'Exonerado',
            self::INAFECTO    => 'Inafecto',
            self::EXPORTACION => 'Exportación',
        };
    }
}
