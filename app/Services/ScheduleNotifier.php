<?php

namespace App\Services;

use App\Enums\NotificationType;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\BusinessHour;
use App\Models\Notification;
use App\Models\ScheduleBlock;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Notifies a schedule change that leaves appointments to reschedule. The administrator
 * notifies the physician and the secretary; the physician notifies the administrator and
 * the secretary. The author is never notified, and the secretary does not manage the schedule.
 */
class ScheduleNotifier
{
    /**
     * @param  array{dia_semana: int|string, hora_inicio: string, hora_fin: string}|null  $after  New values, or null when the shift was deleted.
     * @param  Collection<int, Appointment>  $citas
     */
    public function shiftChanged(User $author, BusinessHour $before, ?array $after, Collection $citas): void
    {
        $antes = self::shiftLabel($before->dia_semana, $before->hora_inicio, $before->hora_fin);

        if ($after === null) {
            $this->notify($author, NotificationType::TurnoEliminado, "Eliminó el turno del {$antes}.", $citas);

            return;
        }

        $despues = self::shiftLabel((int) $after['dia_semana'], $after['hora_inicio'], $after['hora_fin']);
        $this->notify($author, NotificationType::TurnoEditado, "Cambió el turno del {$antes} al {$despues}.", $citas);
    }

    /**
     * @param  Collection<int, Appointment>  $citas
     */
    public function blockSaved(User $author, ScheduleBlock $block, bool $created, Collection $citas): void
    {
        [$dias, $horas] = self::blockLabel($block);

        if ($block->isAbsence()) {
            if ($created) {
                $cuantas = match ($citas->count()) {
                    0 => 'No hay citas por reprogramar.',
                    1 => '1 cita quedó por reprogramar.',
                    default => "{$citas->count()} citas quedaron por reprogramar.",
                };
                $this->notifySecretaries($author, NotificationType::AusenciaCreada, "El doctor estará ausente {$dias}{$horas} ({$block->motivo}). {$cuantas}", $block, $citas);
            }

            return;
        }

        $accion = $created ? 'Registró como no laborable' : 'Cambió el día no laborable a';

        $this->notify(
            $author,
            $created ? NotificationType::BloqueoCreado : NotificationType::BloqueoEditado,
            "{$accion} {$dias}{$horas} ({$block->motivo}).",
            $citas,
        );
    }

    /**
     * The physician came back before the end of an absence ("Terminar ahora"): its remaining
     * hours are free again in the agenda.
     */
    public function absenceEndedEarly(User $author, ScheduleBlock $block): void
    {
        if (! $block->isAbsence()) {
            return;
        }

        $hasta = $block->isFullDay()
            ? 'el '.AgendaService::formatDate($block->fecha_fin)
            : 'el '.AgendaService::formatDate($block->fecha_fin).' a las '.AgendaService::formatTime($block->hora_fin);

        $this->notifySecretaries(
            $author,
            NotificationType::AusenciaTerminada,
            "El doctor terminó antes su ausencia ({$block->motivo}): ahora termina {$hasta}. Las horas siguientes vuelven a estar libres en la agenda.",
            $block,
            new Collection,
        );
    }

    /**
     * @param  Collection<int, Appointment>  $citas
     */
    private function notifySecretaries(User $author, NotificationType $tipo, string $mensaje, ScheduleBlock $block, Collection $citas): void
    {
        $recipients = User::where('activo', true)->where('rol', UserRole::Secretaria)->pluck('id');

        if ($recipients->isEmpty()) {
            return;
        }

        $notification = Notification::create([
            'tipo' => $tipo,
            'titulo' => $tipo->titulo(),
            'mensaje' => $mensaje,
            'creado_por' => $author->getKey(),
            'datos' => [
                'fecha' => $citas->first()?->fecha->toDateString() ?? $block->fecha_inicio->toDateString(),
                'bloqueo_id' => $block->id,
                'citas' => self::citasData($citas),
            ],
        ]);

        $notification->recipients()->createMany($recipients->map(fn (int $id) => ['user_id' => $id])->all());
    }

    /**
     * @param  Collection<int, Appointment>  $citas
     * @return list<array{id: int, fecha: string, hora: string, hora_fin: string, paciente: string}>
     */
    private static function citasData(Collection $citas): array
    {
        return $citas->map(fn (Appointment $cita) => [
            'id' => $cita->id,
            'fecha' => $cita->fecha->toDateString(),
            'hora' => AgendaService::formatTime($cita->hora_inicio),
            'hora_fin' => AgendaService::formatTime($cita->hora_fin),
            'paciente' => "{$cita->patient->nombres} {$cita->patient->apellidos}",
        ])->values()->all();
    }

    /**
     * @return array{0: string, 1: string} Days ("el 25/12/2026" or "del ... al ...") and hours (" de 10:00 a 11:00" or "").
     */
    private static function blockLabel(ScheduleBlock $block): array
    {
        $dias = $block->fecha_inicio->isSameDay($block->fecha_fin)
            ? 'el '.AgendaService::formatDate($block->fecha_inicio)
            : 'del '.AgendaService::formatDate($block->fecha_inicio).' al '.AgendaService::formatDate($block->fecha_fin);
        $horas = $block->isFullDay()
            ? ''
            : ' de '.AgendaService::formatTime($block->hora_inicio).' a '.AgendaService::formatTime($block->hora_fin);

        return [$dias, $horas];
    }

    /**
     * @param  Collection<int, Appointment>  $citas
     */
    private function notify(User $author, NotificationType $tipo, string $cambio, Collection $citas): void
    {
        if ($citas->isEmpty() || $author->hasRole(UserRole::Secretaria)) {
            return;
        }

        $recipients = User::where('activo', true)
            ->whereKeyNot($author->getKey())
            ->where('rol', '!=', $author->rol)
            ->pluck('id');

        if ($recipients->isEmpty()) {
            return;
        }

        $notification = Notification::create([
            'tipo' => $tipo,
            'titulo' => $tipo->titulo(),
            'mensaje' => $cambio.' '.($citas->count() === 1
                ? '1 cita quedó por reprogramar.'
                : "{$citas->count()} citas quedaron por reprogramar."),
            'creado_por' => $author->getKey(),
            'datos' => [
                'fecha' => $citas->first()->fecha->toDateString(),
                'citas' => self::citasData($citas),
            ],
        ]);

        $notification->recipients()->createMany($recipients->map(fn (int $id) => ['user_id' => $id])->all());
    }

    private static function shiftLabel(int $dia, string $inicio, string $fin): string
    {
        return BusinessHour::DIAS[$dia].' de '.AgendaService::formatTime($inicio).' a '.AgendaService::formatTime($fin);
    }
}
