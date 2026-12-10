<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\BusinessHour;
use App\Models\ScheduleBlock;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Availability rules of the agenda: business hours (RF26), blocked days (RF27)
 * and appointment overlaps. Times are handled as minutes since midnight.
 */
class AgendaService
{
    /**
     * Minutes between the selectable times of an appointment (start and end).
     */
    public const int PASO_MINUTOS = 15;

    /**
     * Shortest appointment allowed, in minutes.
     */
    public const int DURACION_MINIMA = 15;

    /**
     * Get the default length of an appointment in minutes, used when its type has no suggested duration.
     */
    public function appointmentDuration(): int
    {
        return config('consultorio.duracion_cita');
    }

    /**
     * Single source of truth for "is this range free?": explain why an appointment cannot
     * take the given range, or return null when it can. It checks, in order: the past, the
     * blocks, the shifts and the other active appointments (cancelled ones never count).
     *
     * @param  int  $start  Minutes since midnight.
     * @param  int  $end  Minutes since midnight, after $start.
     * @param  Appointment|null  $ignoring  Appointment being edited, so its own range is not taken.
     * @return array{campo: 'fecha'|'hora_inicio', mensaje: string}|null
     */
    public function rangeUnavailabilityReason(CarbonInterface $fecha, int $start, int $end, ?Appointment $ignoring = null): ?array
    {
        $fecha = CarbonImmutable::instance($fecha)->startOfDay();

        if ($fecha->addMinutes($start)->isPast()) {
            return ['campo' => 'fecha', 'mensaje' => 'No se pueden agendar citas en fechas u horas pasadas.'];
        }

        $block = $this->blocksOn($fecha)->first(fn (ScheduleBlock $block) => $this->blockOverlaps($block, $start, $end));

        if ($block) {
            return ['campo' => 'fecha', 'mensaje' => $this->blockMessage($fecha, $block)];
        }

        $shifts = BusinessHour::forDate($fecha);

        if ($shifts->isEmpty()) {
            return ['campo' => 'fecha', 'mensaje' => $this->closedWeekdayMessage($fecha)];
        }

        $fitsInAShift = $shifts->contains(fn (BusinessHour $shift) => $this->shiftContains($shift, $start, $end));

        if (! $fitsInAShift) {
            return ['campo' => 'hora_inicio', 'mensaje' => sprintf(
                'La cita de %s a %s queda fuera del horario de atención del %s %s: %s.',
                self::formatMinutes($start),
                self::formatMinutes($end),
                BusinessHour::DIAS[$fecha->dayOfWeekIso],
                self::formatDate($fecha),
                $shifts->map(fn (BusinessHour $shift) => self::formatTime($shift->hora_inicio).'–'.self::formatTime($shift->hora_fin))->join(' y '),
            )];
        }

        $conflict = $this->activeAppointmentsOn($fecha, $ignoring)
            ->first(fn (Appointment $appointment) => $this->appointmentOverlaps($appointment, $start, $end));

        if ($conflict) {
            return ['campo' => 'hora_inicio', 'mensaje' => sprintf(
                'Se cruza con otra cita del %s de %s a %s.',
                self::formatDate($fecha),
                self::formatMinutes($conflict->startMinutes()),
                self::formatMinutes($conflict->endMinutes()),
            )];
        }

        return null;
    }

    /**
     * Validate the range of an appointment as sent by the user ("H:i" times): both on the
     * PASO_MINUTOS grid, at least DURACION_MINIMA long and free in the agenda.
     *
     * @return array{campo: 'fecha'|'hora_inicio'|'hora_fin', mensaje: string}|null
     */
    public function appointmentRangeError(CarbonInterface $fecha, string $horaInicio, string $horaFin, ?Appointment $ignoring = null): ?array
    {
        $start = self::toMinutes($horaInicio);
        $end = self::toMinutes($horaFin);

        foreach (['hora_inicio' => $start, 'hora_fin' => $end] as $campo => $minutes) {
            if ($minutes % self::PASO_MINUTOS !== 0) {
                return ['campo' => $campo, 'mensaje' => 'Las horas van en pasos de 15 minutos (por ejemplo 09:00, 09:15, 09:30 o 09:45).'];
            }
        }

        if ($end - $start < self::DURACION_MINIMA) {
            return ['campo' => 'hora_fin', 'mensaje' => 'La cita debe durar al menos '.self::DURACION_MINIMA.' minutos.'];
        }

        return $this->rangeUnavailabilityReason($fecha, $start, $end, $ignoring);
    }

    /**
     * Explain why the clinic does not attend at all on the given date, or
     * return null when it attends at least part of the day.
     */
    public function closedDayReason(CarbonInterface $fecha): ?string
    {
        $fecha = CarbonImmutable::instance($fecha)->startOfDay();

        if ($fecha->lt(today())) {
            return 'No se pueden agendar citas en fechas pasadas.';
        }

        $fullDayBlock = $this->blocksOn($fecha)->first(fn (ScheduleBlock $block) => $block->isFullDay());

        if ($fullDayBlock) {
            return $this->blockMessage($fecha, $fullDayBlock);
        }

        if (BusinessHour::forDate($fecha)->isEmpty()) {
            return $this->closedWeekdayMessage($fecha);
        }

        return null;
    }

    /**
     * Get the free ranges of a day: the shifts minus the blocks, the active appointments
     * (except $ignoring) and the time already past. Starts are rounded up to the next
     * PASO_MINUTOS and ranges shorter than DURACION_MINIMA are dropped.
     *
     * @return list<array{0: int, 1: int}> Pairs of minutes since midnight, ordered.
     */
    public function freeIntervals(CarbonInterface $fecha, ?Appointment $ignoring = null): array
    {
        $fecha = CarbonImmutable::instance($fecha)->startOfDay();

        if ($this->closedDayReason($fecha) !== null) {
            return [];
        }

        // toBase(): an empty Eloquent collection keeps its model type after map() and merge() would call getKey() on the ranges.
        $taken = $this->activeAppointmentsOn($fecha, $ignoring)->toBase()
            ->map(fn (Appointment $appointment) => [$appointment->startMinutes(), $appointment->endMinutes()])
            ->merge($this->blocksOn($fecha)->toBase()->map(fn (ScheduleBlock $block) => [self::toMinutes($block->hora_inicio), self::toMinutes($block->hora_fin)]));

        if ($fecha->isToday()) {
            $now = now();
            $taken->push([0, $now->hour * 60 + $now->minute + ($now->second > 0 ? 1 : 0)]);
        }

        $intervals = [];

        foreach (BusinessHour::forDate($fecha) as $shift) {
            $free = [[self::toMinutes($shift->hora_inicio), self::toMinutes($shift->hora_fin)]];

            foreach ($taken as [$takenStart, $takenEnd]) {
                $free = collect($free)->flatMap(fn (array $range) => $takenEnd <= $range[0] || $takenStart >= $range[1]
                    ? [$range]
                    : array_filter([[$range[0], $takenStart], [$takenEnd, $range[1]]], fn (array $part) => $part[0] < $part[1])
                )->all();
            }

            foreach ($free as [$freeStart, $freeEnd]) {
                $freeStart = (int) (ceil($freeStart / self::PASO_MINUTOS) * self::PASO_MINUTOS);

                if ($freeEnd - $freeStart >= self::DURACION_MINIMA) {
                    $intervals[] = [$freeStart, $freeEnd];
                }
            }
        }

        usort($intervals, fn (array $a, array $b) => $a[0] <=> $b[0]);

        return $intervals;
    }

    /**
     * Get the free appointment start times of a day, in "H:i" format, every PASO_MINUTOS
     * minutes, leaving at least DURACION_MINIMA free after each one.
     *
     * @return list<string>
     */
    public function availableSlots(CarbonInterface $fecha, ?Appointment $ignoring = null): array
    {
        $slots = [];

        foreach ($this->freeIntervals($fecha, $ignoring) as [$freeStart, $freeEnd]) {
            for ($start = $freeStart; $start + self::DURACION_MINIMA <= $freeEnd; $start += self::PASO_MINUTOS) {
                $slots[] = self::formatMinutes($start);
            }
        }

        return $slots;
    }

    /**
     * Get the pending appointments that fall inside a block, so they can be rescheduled.
     *
     * @return Collection<int, Appointment>
     */
    public function affectedAppointments(ScheduleBlock $block): Collection
    {
        return $this->appointmentsInsideBlock($block);
    }

    /**
     * Count the pending appointments affected by each block with one query for all of them.
     *
     * @param  Collection<int, ScheduleBlock>  $blocks
     * @return array<int, int> Number of affected appointments by block id.
     */
    public function affectedCounts(Collection $blocks): array
    {
        if ($blocks->isEmpty()) {
            return [];
        }

        $appointments = Appointment::pending()
            ->whereBetween('fecha', [
                $blocks->min(fn (ScheduleBlock $block) => $block->fecha_inicio->toDateString()),
                $blocks->max(fn (ScheduleBlock $block) => $block->fecha_fin->toDateString()),
            ])
            ->get();

        return $blocks->mapWithKeys(fn (ScheduleBlock $block) => [
            $block->getKey() => $appointments->filter(fn (Appointment $appointment) => $appointment->fecha->toDateString() >= $block->fecha_inicio->toDateString()
                && $appointment->fecha->toDateString() <= $block->fecha_fin->toDateString()
                && $this->blockOverlaps($block, $appointment->startMinutes(), $appointment->endMinutes()))->count(),
        ])->all();
    }

    /**
     * Same as affectedAppointments() for a block that may not be saved yet (create or edit preview).
     *
     * @return Collection<int, Appointment>
     */
    public function appointmentsInsideBlock(ScheduleBlock $block): Collection
    {
        return Appointment::with('patient')
            ->pending()
            ->where('fecha', '>=', $block->fecha_inicio->toDateString())
            ->where('fecha', '<=', $block->fecha_fin->toDateString())
            ->orderBy('fecha')
            ->orderBy('hora_inicio')
            ->get()
            ->filter(fn (Appointment $appointment) => $this->blockOverlaps($block, $appointment->startMinutes(), $appointment->endMinutes()))
            ->values();
    }

    /**
     * Get the pending appointments that a shift change would leave outside the business
     * hours. Call it before applying the change: it compares the shift as stored with the
     * shifts that would remain. Appointments that were already outside are not included,
     * and the destination weekday of a moved shift can only gain hours.
     *
     * @param  array{dia_semana: int|string, hora_inicio: string, hora_fin: string}|null  $replacement  New values of the shift, or null when it is being deleted.
     * @return Collection<int, Appointment>
     */
    public function appointmentsLeftOutOfHours(BusinessHour $shift, ?array $replacement = null): Collection
    {
        $remainingShifts = BusinessHour::where('dia_semana', $shift->dia_semana)->whereKeyNot($shift->getKey())->get();

        if ($replacement !== null && (int) $replacement['dia_semana'] === $shift->dia_semana) {
            $remainingShifts->push(new BusinessHour($replacement));
        }

        return Appointment::with('patient')
            ->pending()
            ->whereRaw('EXTRACT(ISODOW FROM fecha) = ?', [$shift->dia_semana])
            ->orderBy('fecha')
            ->orderBy('hora_inicio')
            ->get()
            ->filter(function (Appointment $appointment) use ($shift, $remainingShifts): bool {
                $start = $appointment->startMinutes();
                $end = $appointment->endMinutes();

                return $this->shiftContains($shift, $start, $end)
                    && ! $remainingShifts->contains(fn (BusinessHour $remaining) => $this->shiftContains($remaining, $start, $end));
            })
            ->values();
    }

    /**
     * Get the pending appointments that the current agenda no longer allows: inside a
     * block, or outside every shift of their weekday. Each one gets `motivo_reprogramar`.
     * They leave the list on their own once rescheduled, cancelled or covered again.
     *
     * @return Collection<int, Appointment>
     */
    public function appointmentsToReschedule(): Collection
    {
        $appointments = Appointment::with('patient')->pending()->orderBy('fecha')->orderBy('hora_inicio')->get();

        if ($appointments->isEmpty()) {
            return $appointments;
        }

        $shifts = BusinessHour::all()->groupBy('dia_semana');
        $blocks = ScheduleBlock::overlappingDates($appointments->first()->fecha, $appointments->last()->fecha)->get();

        return $appointments->filter(function (Appointment $appointment) use ($shifts, $blocks): bool {
            $start = $appointment->startMinutes();
            $end = $appointment->endMinutes();

            $block = $blocks->first(fn (ScheduleBlock $block) => $block->fecha_inicio->lte($appointment->fecha)
                && $block->fecha_fin->gte($appointment->fecha)
                && $this->blockOverlaps($block, $start, $end));

            if ($block) {
                $appointment->motivo_reprogramar = ($block->isAbsence() ? 'Ausencia del doctor: ' : 'Día no laborable: ').$block->motivo;

                return true;
            }

            $fitsInAShift = collect($shifts->get($appointment->fecha->dayOfWeekIso, []))
                ->contains(fn (BusinessHour $shift) => $this->shiftContains($shift, $start, $end));

            if (! $fitsInAShift) {
                $appointment->motivo_reprogramar = 'Fuera del horario de atención';

                return true;
            }

            return false;
        })->values();
    }

    /**
     * @return Collection<int, ScheduleBlock>
     */
    private function blocksOn(CarbonImmutable $fecha): Collection
    {
        return ScheduleBlock::overlappingDates($fecha, $fecha)->orderBy('hora_inicio')->get();
    }

    /**
     * Get the appointments that occupy their slot (scheduled or attended).
     *
     * @return Collection<int, Appointment>
     */
    private function activeAppointmentsOn(CarbonImmutable $fecha, ?Appointment $ignoring = null): Collection
    {
        return Appointment::where('fecha', $fecha->toDateString())
            ->whereIn('estado', [AppointmentStatus::Programada, AppointmentStatus::Atendida])
            ->when($ignoring, fn ($query) => $query->whereKeyNot($ignoring->getKey()))
            ->get();
    }

    private function shiftContains(BusinessHour $shift, int $start, int $end): bool
    {
        return $start >= self::toMinutes($shift->hora_inicio) && $end <= self::toMinutes($shift->hora_fin);
    }

    private function blockOverlaps(ScheduleBlock $block, int $start, int $end): bool
    {
        return $block->isFullDay()
            || ($start < self::toMinutes($block->hora_fin) && self::toMinutes($block->hora_inicio) < $end);
    }

    private function appointmentOverlaps(Appointment $appointment, int $start, int $end): bool
    {
        return $start < $appointment->endMinutes() && $appointment->startMinutes() < $end;
    }

    private function blockMessage(CarbonImmutable $fecha, ScheduleBlock $block): string
    {
        $quien = $block->isAbsence() ? 'El doctor no atiende' : 'El consultorio no atiende';

        if ($block->isFullDay()) {
            return "{$quien} el ".self::formatDate($fecha).": {$block->motivo}";
        }

        return sprintf(
            '%s el %s de %s a %s: %s',
            $quien,
            self::formatDate($fecha),
            self::formatTime($block->hora_inicio),
            self::formatTime($block->hora_fin),
            $block->motivo,
        );
    }

    private function closedWeekdayMessage(CarbonImmutable $fecha): string
    {
        $dia = BusinessHour::DIAS[$fecha->dayOfWeekIso];

        return 'El consultorio no atiende los '.(str_ends_with($dia, 's') ? $dia : $dia.'s').'.';
    }

    /**
     * Convert "H:i" or "H:i:s" into minutes since midnight.
     */
    public static function toMinutes(string $time): int
    {
        [$hours, $minutes] = explode(':', $time);

        return (int) $hours * 60 + (int) $minutes;
    }

    /**
     * Format a database time ("H:i:s") as "H:i".
     */
    public static function formatTime(string $time): string
    {
        return substr($time, 0, 5);
    }

    /**
     * Format a date as "dd/mm/yyyy" for user-facing messages.
     */
    public static function formatDate(CarbonInterface $fecha): string
    {
        return $fecha->format('d/m/Y');
    }

    /**
     * Format minutes since midnight as "H:i".
     */
    public static function formatMinutes(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
