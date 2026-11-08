<?php

namespace App\Enums;

/**
 * Where a block stands in time. Only upcoming blocks can be freely edited or deleted; a block
 * in progress can only be shortened ("Terminar ahora") and a past one is kept as history.
 */
enum ScheduleBlockStatus: string
{
    case Proximo = 'proximo';
    case EnCurso = 'en_curso';
    case Pasado = 'pasado';
}
