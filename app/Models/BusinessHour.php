<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\BusinessHourFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * An opening shift of the clinic for one weekday (ISO: 1 = Monday ... 7 = Sunday).
 * A weekday may have several shifts (up to MAX_TURNOS_POR_DIA) that never overlap (RF26).
 */
#[Fillable(['dia_semana', 'hora_inicio', 'hora_fin'])]
class BusinessHour extends Model
{
    /** @use HasFactory<BusinessHourFactory> */
    use HasFactory;

    /**
     * Maximum number of shifts per weekday.
     */
    public const int MAX_TURNOS_POR_DIA = 8;

    /**
     * Spanish weekday names indexed by ISO weekday number.
     */
    public const array DIAS = [
        1 => 'lunes',
        2 => 'martes',
        3 => 'miércoles',
        4 => 'jueves',
        5 => 'viernes',
        6 => 'sábado',
        7 => 'domingo',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dia_semana' => 'integer',
        ];
    }

    /**
     * Get the shifts of the given date's weekday, ordered by start time.
     *
     * @return Collection<int, BusinessHour>
     */
    public static function forDate(CarbonInterface $date): Collection
    {
        return self::where('dia_semana', $date->dayOfWeekIso)->orderBy('hora_inicio')->get();
    }

    /**
     * Get the Spanish name of the weekday.
     */
    public function nombreDia(): string
    {
        return self::DIAS[$this->dia_semana];
    }
}
