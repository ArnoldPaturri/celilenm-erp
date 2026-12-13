<?php

namespace Webkul\Peru\Enums;

enum CpeType: string
{
    case FACTURA = '01';

    case BOLETA = '03';

    case NOTA_CREDITO = '07';

    case NOTA_DEBITO = '08';

    public function label(): string
    {
        return match ($this) {
            self::FACTURA      => 'Factura',
            self::BOLETA       => 'Boleta',
            self::NOTA_CREDITO => 'Nota de crédito',
            self::NOTA_DEBITO  => 'Nota de débito',
        };
    }
}
