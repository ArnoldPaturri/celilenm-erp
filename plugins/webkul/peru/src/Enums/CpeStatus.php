<?php

namespace Webkul\Peru\Enums;

enum CpeStatus: string
{
    case PENDIENTE = 'pending';

    case ENVIADO = 'sent';

    case ACEPTADO = 'accepted';

    case RECHAZADO = 'rejected';

    case ANULADO = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PENDIENTE => 'Pendiente',
            self::ENVIADO   => 'Enviado',
            self::ACEPTADO  => 'Aceptado',
            self::RECHAZADO => 'Rechazado',
            self::ANULADO   => 'Anulado',
        };
    }
}
