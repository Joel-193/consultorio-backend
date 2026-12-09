<?php

namespace App\Models;

use App\Enums\ScheduleBlockStatus;
use App\Enums\ScheduleBlockType;
use App\Services\AgendaService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\ScheduleBlockFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A period when the clinic does not attend (RF27): a clinic closure registered by the
 * administrator (whole days) or a physician absence (whole days or hours). Without hours it
 * blocks the whole day; with hours it blocks that time range on every day between
 * fecha_inicio and fecha_fin. registrado_por is who created it.
 */
#[Fillable(['tipo', 'fecha_inicio', 'fecha_fin', 'hora_inicio', 'hora_fin', 'motivo', 'registrado_por'])]
class ScheduleBlock extends Model
{
    /** @use HasFactory<ScheduleBlockFactory> */
    use HasFactory;

    /**
     * Longest physician absence, in months from fecha_inicio to fecha_fin. Clinic closures have no limit.
     */
    public const int MAX_DURACION_BLOQUEO_MEDICO_MESES = 1;

    /**
     * Last allowed end date of a physician absence that starts on the given date.
     */
    public static function maxAbsenceEnd(CarbonInterface $inicio): CarbonImmutable
    {
        return CarbonImmutable::instance($inicio)->addMonthsNoOverflow(self::MAX_DURACION_BLOQUEO_MEDICO_MESES);
    }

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
            'tipo' => ScheduleBlockType::class,
            'citas_afectadas' => 'integer',
        ];
    }

    /**
     * Get the moment the block starts: its first day at hora_inicio (or midnight).
     */
    public function startsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->fecha_inicio->toDateString().' '.($this->hora_inicio ?? '00:00'));
    }

    /**
     * Get the moment the block ends: its last day at hora_fin (or the following midnight).
     */
    public function endsAt(): CarbonImmutable
    {
        return $this->hora_fin === null
            ? CarbonImmutable::parse($this->fecha_fin->toDateString())->addDay()
            : CarbonImmutable::parse($this->fecha_fin->toDateString().' '.$this->hora_fin);
    }

    /**
     * Determine whether the block has not started, is in progress or already ended.
     */
    public function status(): ScheduleBlockStatus
    {
        $now = now();

        return match (true) {
            $now->lt($this->startsAt()) => ScheduleBlockStatus::Proximo,
            $now->lt($this->endsAt()) => ScheduleBlockStatus::EnCurso,
            default => ScheduleBlockStatus::Pasado,
        };
    }

    /**
     * Shorten a block in progress so it ends now ("Terminar ahora") and the rest of the agenda
     * is freed. Past days are left as they were:
     * - Today's part in progress, block started today: it ends at the current time rounded up
     *   to 15 minutes (a whole day becomes 00:00 to that time).
     * - Today's part in progress or not started yet, block started on an earlier day: it ends yesterday.
     * - Today's hours already over: it ends today.
     */
    public function endNow(): void
    {
        $now = now();
        $today = $now->copy()->startOfDay();
        $nowMinutes = $now->hour * 60 + $now->minute + ($now->second > 0 ? 1 : 0);
        $roundedNow = (int) (ceil($nowMinutes / 15) * 15);
        $todayStart = $this->hora_inicio ? AgendaService::toMinutes($this->hora_inicio) : 0;
        $todayEnd = $this->hora_fin ? AgendaService::toMinutes($this->hora_fin) : 24 * 60;

        if ($nowMinutes >= $todayEnd) {
            $this->fecha_fin = $today;
        } elseif ($this->fecha_inicio->lt($today)) {
            $this->fecha_fin = $today->copy()->subDay();
        } else {
            $this->fecha_fin = $today;
            $this->hora_inicio ??= '00:00';
            $this->hora_fin = AgendaService::formatMinutes(min(max($roundedNow, $todayStart + 15), 24 * 60 - 1));
        }

        $this->save();
    }

    /**
     * Determine if the block is a physician absence (otherwise, a clinic closure).
     */
    public function isAbsence(): bool
    {
        return $this->tipo === ScheduleBlockType::AusenciaMedico;
    }

    /**
     * Filter blocks by their status at the current moment.
     *
     * @param  Builder<ScheduleBlock>  $query
     */
    #[Scope]
    protected function withStatus(Builder $query, ScheduleBlockStatus $status): void
    {
        $now = now();
        $today = $now->toDateString();
        $time = $now->format('H:i:s');

        $started = fn (Builder $query) => $query->where('fecha_inicio', '<', $today)
            ->orWhere(fn (Builder $query) => $query->where('fecha_inicio', $today)->where(fn (Builder $query) => $query->whereNull('hora_inicio')->orWhere('hora_inicio', '<=', $time)));
        $ended = fn (Builder $query) => $query->where('fecha_fin', '<', $today)
            ->orWhere(fn (Builder $query) => $query->where('fecha_fin', $today)->whereNotNull('hora_fin')->where('hora_fin', '<=', $time));

        match ($status) {
            ScheduleBlockStatus::Proximo => $query->whereNot($started),
            ScheduleBlockStatus::EnCurso => $query->where($started)->whereNot($ended),
            ScheduleBlockStatus::Pasado => $query->where($ended),
        };
    }

    /**
     * Filter blocks that touch any day between the given dates.
     *
     * @param  Builder<ScheduleBlock>  $query
     */
    #[Scope]
    protected function overlappingDates(Builder $query, CarbonInterface $from, CarbonInterface $to): void
    {
        $query->where('fecha_inicio', '<=', $to->toDateString())->where('fecha_fin', '>=', $from->toDateString());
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
