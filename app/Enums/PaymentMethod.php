<?php

namespace App\Enums;

/**
 * How a payment was made. Cards and online payments are out of scope.
 */
enum PaymentMethod: string
{
    case Efectivo = 'efectivo';
    case Transferencia = 'transferencia';

    public function label(): string
    {
        return match ($this) {
            self::Efectivo => 'Efectivo',
            self::Transferencia => 'Transferencia',
        };
    }
}
