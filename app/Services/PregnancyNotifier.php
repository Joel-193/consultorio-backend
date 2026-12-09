<?php

namespace App\Services;

use App\Enums\NotificationType;
use App\Enums\PregnancyClosureReason;
use App\Enums\PregnancyStatus;
use App\Enums\UserRole;
use App\Models\Notification;
use App\Models\Patient;
use App\Models\Pregnancy;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Warns the physician about ongoing pregnancies that are probably abandoned: more than
 * Pregnancy::SEMANAS_SIN_CIERRE weeks since the FUM and no outcome. Each pregnancy is
 * notified once while it stays open; nothing is closed automatically.
 *
 * There is no "physician in charge" of a patient (a single-doctor clinic), so every
 * active physician is notified. The notification has no author: the system creates it.
 */
class PregnancyNotifier
{
    /**
     * Notify every pending pregnancy and return how many were notified.
     */
    public function notifyPregnanciesWithoutClosure(): int
    {
        $physicians = User::where('activo', true)->where('rol', UserRole::Medico)->pluck('id');

        if ($physicians->isEmpty()) {
            return 0;
        }

        $pregnancies = $this->pendingPregnancies();
        $pregnancies->each(fn (Pregnancy $pregnancy) => $this->notify($pregnancy, $physicians->all()));

        return $pregnancies->count();
    }

    /**
     * Ongoing pregnancies of active patients past the threshold and not notified yet.
     *
     * @return Collection<int, Pregnancy>
     */
    public function pendingPregnancies(): Collection
    {
        return Pregnancy::with('patient')
            ->where('estado', PregnancyStatus::EnCurso)
            ->where('fum', '<', today()->subWeeks(Pregnancy::SEMANAS_SIN_CIERRE)->toDateString())
            ->whereIn('patient_id', Patient::select('id'))
            ->whereNotExists(fn ($query) => $query->from('notifications')
                ->where('tipo', NotificationType::EmbarazoSinCierre)
                ->whereRaw("(datos->>'embarazo_id')::bigint = pregnancies.id"))
            ->orderBy('fum')
            ->get();
    }

    /**
     * Create the notification of one pregnancy for the given users.
     *
     * @param  list<int>  $recipientIds
     */
    public function notify(Pregnancy $pregnancy, array $recipientIds): Notification
    {
        $patient = $pregnancy->patient;
        $semanas = $pregnancy->weeksOn();

        $notification = Notification::create([
            'tipo' => NotificationType::EmbarazoSinCierre,
            'titulo' => NotificationType::EmbarazoSinCierre->titulo(),
            'mensaje' => "{$patient->nombres} {$patient->apellidos} ({$patient->numero_historia}) lleva {$semanas} semanas desde la FUM ("
                .AgendaService::formatDate($pregnancy->fum).') sin desenlace registrado. Revise si corresponde cerrar el embarazo: '
                .PregnancyClosureReason::OPCIONES.'.',
            'creado_por' => null,
            'datos' => [
                'fecha' => today()->toDateString(),
                'citas' => [],
                'embarazo_id' => $pregnancy->id,
                'patient_id' => $patient->id,
            ],
        ]);

        $notification->recipients()->createMany(array_map(fn (int $id) => ['user_id' => $id], $recipientIds));

        return $notification;
    }
}
