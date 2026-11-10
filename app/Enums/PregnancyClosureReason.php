<?php

namespace App\Enums;

/**
 * Why a pregnancy was closed. Losses are split by type for the clinical record;
 * `abandono` means the patient stopped coming without a known outcome.
 */
enum PregnancyClosureReason: string
{
    case Parto = 'parto';
    case Cesarea = 'cesarea';
    case AbortoEspontaneo = 'aborto_espontaneo';
    case AbortoInducido = 'aborto_inducido';
    case Ectopico = 'ectopico';
    case Mola = 'mola';
    case Abandono = 'abandono';
    case Traslado = 'traslado';
    case Otro = 'otro';

    /**
     * Reasons, grouped as the physician reads them, for the messages that ask to close a pregnancy.
     */
    public const string OPCIONES = 'aborto o pérdida (espontáneo, inducido, ectópico o mola), parto o cesárea, abandono, traslado u otro';

    public function label(): string
    {
        return match ($this) {
            self::Parto => 'Parto',
            self::Cesarea => 'Cesárea',
            self::AbortoEspontaneo => 'Aborto espontáneo',
            self::AbortoInducido => 'Aborto inducido',
            self::Ectopico => 'Embarazo ectópico',
            self::Mola => 'Embarazo molar',
            self::Abandono => 'Abandono (dejó de asistir)',
            self::Traslado => 'Traslado a otro establecimiento',
            self::Otro => 'Otro',
        };
    }

    /**
     * Whether the closing date is the actual end of the pregnancy (birth or loss), so it cannot
     * be later than the longest plausible gestation. For abandonment, transfer or other reasons
     * it is the last date with news of the pregnancy.
     */
    public function endsGestation(): bool
    {
        return ! in_array($this, [self::Abandono, self::Traslado, self::Otro], true);
    }
}
