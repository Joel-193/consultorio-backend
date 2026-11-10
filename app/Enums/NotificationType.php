<?php

namespace App\Enums;

/**
 * Schedule changes that notify the other roles because they leave appointments to reschedule.
 * Creating a shift or deleting a block only frees time, so they never notify. Physician
 * absences notify only the secretary: when created (always) and when ended early.
 * The system (no author) notifies the physician once about an ongoing pregnancy past
 * Pregnancy::SEMANAS_SIN_CIERRE weeks without an outcome.
 */
enum NotificationType: string
{
    case TurnoEditado = 'turno_editado';
    case TurnoEliminado = 'turno_eliminado';
    case BloqueoCreado = 'bloqueo_creado';
    case BloqueoEditado = 'bloqueo_editado';
    case AusenciaCreada = 'ausencia_creada';
    case AusenciaTerminada = 'ausencia_terminada';
    case EmbarazoSinCierre = 'embarazo_sin_cierre';

    public function titulo(): string
    {
        return match ($this) {
            self::TurnoEditado => 'Turno actualizado',
            self::TurnoEliminado => 'Turno eliminado',
            self::BloqueoCreado => 'Día no laborable registrado',
            self::BloqueoEditado => 'Día no laborable actualizado',
            self::AusenciaCreada => 'Ausencia del doctor',
            self::AusenciaTerminada => 'El doctor volvió antes',
            self::EmbarazoSinCierre => 'Embarazo sin cierre',
        };
    }
}
