<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\ScheduleBlockFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A period when the clinic does not attend: holidays, vacations, congresses (RF27).
 * Without hours it blocks the whole day; with hours it blocks that time range on
 * every day between fecha_inicio and fecha_fin.
 */
#[Fillable(['fecha_inicio', 'fecha_fin', 'hora_inicio', 'hora_fin', 'motivo', 'registrado_por'])]
class ScheduleBlock extends Model
{
    /** @use HasFactory<ScheduleBlockFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date:Y-m-d',
            'fecha_fin' => 'date:Y-m-d',
        ];
    }

    /**
     * Filter blocks that touch any day between the given dates.
     *
     * @param  Builder<ScheduleBlock>  $query
     */
    #[Scope]
    protected function overlappingDates(Builder $query, CarbonInterface $from, CarbonInterface $to): void
    {
        $query->whereDate('fecha_inicio', '<=', $to)->whereDate('fecha_fin', '>=', $from);
    }

    /**
     * Determine if the block covers the whole day.
     */
    public function isFullDay(): bool
    {
        return $this->hora_inicio === null;
    }

    /**
     * Get the user who registered the block.
     *
     * @return BelongsTo<User, $this>
     */
    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }
}
