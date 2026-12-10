<?php

namespace App\Services;

use App\Enums\NotificationType;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Notification;
use App\Models\User;

/**
 * Tells the physician about an appointment the secretary booked or moved (B-20). The
 * physician only reads the agenda, so this notification is informative: it asks for no action.
 * Every active physician except the author is notified; the author is never notified.
 */
class AppointmentNotifier
{
    /**
     * Create the notification for a booked (or rescheduled) appointment. Returns null when
     * there is no physician to notify.
     */
    public function notify(User $author, Appointment $appointment, bool $rescheduled = false): ?Notification
    {
        $physicians = User::where('activo', true)
            ->where('rol', UserRole::Medico)
            ->whereKeyNot($author->getKey())
            ->pluck('id');

        if ($physicians->isEmpty()) {
            return null;
        }

        $appointment->loadMissing('patient');
        $fecha = AgendaService::formatDate($appointment->fecha);
        $hora = AgendaService::formatTime($appointment->hora_inicio);
        $paciente = "{$appointment->patient->nombres} {$appointment->patient->apellidos}";
        $cambio = $rescheduled ? 'Cita reprogramada' : 'Cita nueva';

        $notification = Notification::create([
            'tipo' => NotificationType::CitaCreada,
            'titulo' => NotificationType::CitaCreada->titulo(),
            'mensaje' => "{$cambio}: {$paciente} el {$fecha} a las {$hora}.",
            'creado_por' => $author->getKey(),
            'datos' => [
                'fecha' => $appointment->fecha->toDateString(),
                'citas' => [[
                    'id' => $appointment->id,
                    'fecha' => $appointment->fecha->toDateString(),
                    'hora' => $hora,
                    'hora_fin' => AgendaService::formatTime($appointment->hora_fin),
                    'paciente' => $paciente,
                ]],
            ],
        ]);

        $notification->recipients()->createMany($physicians->map(fn (int $id) => ['user_id' => $id])->all());

        return $notification;
    }
}
