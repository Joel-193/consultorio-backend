<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Medico = 'medico';
    case Secretaria = 'secretaria';
}
