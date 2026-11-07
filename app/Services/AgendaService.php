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
     * Get the length of an appointment in minutes.
     */
    public function appointmentDuration(): int
    {
        return config('consultorio.duracion_cita');
    }

    /**
     * Explain why an appointment cannot be booked at the given date and time,
     * or return null when the slot is bookable.
     *
     * @return array{campo: 'fecha'|'hora', mensaje: string}|null
     */
    public function unavailabilityReason(CarbonInterface $fecha, string $hora, ?Appointment $ignoring = null): ?array
    {
        $fecha = CarbonImmutable::instance($fecha)->startOfDay();
        $start = self::toMinutes($hora);
        $end = $start + $this->appointmentDuration();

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
            return ['campo' => 'hora', 'mensaje' => sprintf(
                'La cita de las %s (%d minutos) queda fuera del horario de atención del %s %s: %s.',
                self::formatMinutes($start),
                $this->appointmentDuration(),
                BusinessHour::DIAS[$fecha->dayOfWeekIso],
                self::formatDate($fecha),
                $shifts->map(fn (BusinessHour $shift) => self::formatTime($shift->hora_inicio).'–'.self::formatTime($shift->hora_fin))->join(' y '),
            )];
        }

        $conflict = $this->activeAppointmentsOn($fecha, $ignoring)
            ->first(fn (Appointment $appointment) => $this->appointmentOverlaps($appointment, $start, $end));

        if ($conflict) {
            return ['campo' => 'hora', 'mensaje' => sprintf(
                'Ya existe una cita el %s a las %s.',
                self::formatDate($fecha),
                self::formatTime($conflict->hora),
            )];
        }

        return null;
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
     * Get the free appointment start times of a day, in "H:i" format.
     *
     * @return list<string>
     */
    public function availableSlots(CarbonInterface $fecha): array
    {
        $fecha = CarbonImmutable::instance($fecha)->startOfDay();

        if ($this->closedDayReason($fecha) !== null) {
            return [];
        }

        $duration = $this->appointmentDuration();
        $blocks = $this->blocksOn($fecha);
        $appointments = $this->activeAppointmentsOn($fecha);
        $slots = [];

        foreach (BusinessHour::forDate($fecha) as $shift) {
            $shiftEnd = self::toMinutes($shift->hora_fin);

            for ($start = self::toMinutes($shift->hora_inicio); $start + $duration <= $shiftEnd; $start += $duration) {
                $end = $start + $duration;

                $isTaken = $fecha->addMinutes($start)->isPast()
                    || $blocks->contains(fn (ScheduleBlock $block) => $this->blockOverlaps($block, $start, $end))
                    || $appointments->contains(fn (Appointment $appointment) => $this->appointmentOverlaps($appointment, $start, $end));

                if (! $isTaken) {
                    $slots[] = self::formatMinutes($start);
                }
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
        return Appointment::with('patient')
            ->pending()
            ->whereDate('fecha', '>=', $block->fecha_inicio)
            ->whereDate('fecha', '<=', $block->fecha_fin)
            ->orderBy('fecha')
            ->orderBy('hora')
            ->get()
            ->filter(fn (Appointment $appointment) => $this->blockOverlaps(
                $block,
                self::toMinutes($appointment->hora),
                self::toMinutes($appointment->hora) + $this->appointmentDuration(),
            ))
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
            ->orderBy('hora')
            ->get()
            ->filter(function (Appointment $appointment) use ($shift, $remainingShifts): bool {
                $start = self::toMinutes($appointment->hora);
                $end = $start + $this->appointmentDuration();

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
        $appointments = Appointment::with('patient')->pending()->orderBy('fecha')->orderBy('hora')->get();

        if ($appointments->isEmpty()) {
            return $appointments;
        }

        $shifts = BusinessHour::all()->groupBy('dia_semana');
        $blocks = ScheduleBlock::overlappingDates($appointments->first()->fecha, $appointments->last()->fecha)->get();

        return $appointments->filter(function (Appointment $appointment) use ($shifts, $blocks): bool {
            $start = self::toMinutes($appointment->hora);
            $end = $start + $this->appointmentDuration();

            $block = $blocks->first(fn (ScheduleBlock $block) => $block->fecha_inicio->lte($appointment->fecha)
                && $block->fecha_fin->gte($appointment->fecha)
                && $this->blockOverlaps($block, $start, $end));

            if ($block) {
                $appointment->motivo_reprogramar = "Día no laborable: {$block->motivo}";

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
        return Appointment::whereDate('fecha', $fecha)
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
        $appointmentStart = self::toMinutes($appointment->hora);

        return $start < $appointmentStart + $this->appointmentDuration() && $appointmentStart < $end;
    }

    private function blockMessage(CarbonImmutable $fecha, ScheduleBlock $block): string
    {
        if ($block->isFullDay()) {
            return 'El consultorio no atiende el '.self::formatDate($fecha).": {$block->motivo}";
        }

        return sprintf(
            'El consultorio no atiende el %s de %s a %s: %s',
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

    private static function formatMinutes(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
