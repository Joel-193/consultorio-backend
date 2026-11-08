<?php

namespace App\Enums;

/**
 * Two kinds of blocked time in the same table (RF27): the administrator closes the clinic
 * for whole days (holidays, vacations) and the physician records an absence by days or hours.
 */
enum ScheduleBlockType: string
{
    case CierreConsultorio = 'cierre_consultorio';
    case AusenciaMedico = 'ausencia_medico';

    /**
     * Get the only type the given role can create, or null when it cannot create blocks.
     */
    public static function forRole(UserRole $rol): ?self
    {
        return match ($rol) {
            UserRole::Admin => self::CierreConsultorio,
            UserRole::Medico => self::AusenciaMedico,
            UserRole::Secretaria => null,
        };
    }
}
