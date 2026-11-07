<?php

namespace App\Enums;

/**
 * Schedule changes that notify the other roles because they leave appointments to reschedule.
 * Creating a shift or deleting a block only frees time, so they never notify.
 */
enum NotificationType: string
{
    case TurnoEditado = 'turno_editado';
    case TurnoEliminado = 'turno_eliminado';
    case BloqueoCreado = 'bloqueo_creado';
    case BloqueoEditado = 'bloqueo_editado';

    public function titulo(): string
    {
        return match ($this) {
            self::TurnoEditado => 'Turno actualizado',
            self::TurnoEliminado => 'Turno eliminado',
            self::BloqueoCreado => 'Día no laborable registrado',
            self::BloqueoEditado => 'Día no laborable actualizado',
        };
    }
}
