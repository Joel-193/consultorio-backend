<?php

namespace App\Enums;

/**
 * A cash payment is `pagado` as soon as it is registered; a transfer stays `pendiente`
 * until the secretary confirms the money arrived. Payments are voided, never deleted.
 */
enum PaymentStatus: string
{
    case Pagado = 'pagado';
    case Pendiente = 'pendiente';
    case Anulado = 'anulado';

    public function label(): string
    {
        return match ($this) {
            self::Pagado => 'Pagado',
            self::Pendiente => 'Pendiente de confirmar',
            self::Anulado => 'Anulado',
        };
    }
}
