<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case Programada = 'programada';
    case Atendida = 'atendida';
    case Cancelada = 'cancelada';
    case NoAsistio = 'no_asistio';
}
