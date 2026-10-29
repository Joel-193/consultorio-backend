<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pagado = 'pagado';
    case Pendiente = 'pendiente';
    case Anulado = 'anulado';
}
