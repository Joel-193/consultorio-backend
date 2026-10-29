<?php

namespace App\Enums;

enum MaritalStatus: string
{
    case Soltera = 'soltera';
    case Casada = 'casada';
    case UnionLibre = 'union_libre';
    case Divorciada = 'divorciada';
    case Viuda = 'viuda';
}
