<?php

namespace App\Http\Resources;

use App\Enums\UserRole;
use App\Services\AgendaService;
use Illuminate\Http\Request;

/**
 * An appointment affected by a change to the agenda. The administrator manages the
 * schedule but has no access to appointments or patients (LOPDP), so any role other
 * than the physician and the secretary only learns when the appointment takes place.
 */
class AffectedAppointmentResource extends AppointmentResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        if ($request->user()?->hasRole(UserRole::Medico, UserRole::Secretaria)) {
            return parent::toArray($request);
        }

        return [
            'id' => $this->id,
            'fecha' => $this->fecha->toDateString(),
            'hora_inicio' => AgendaService::formatTime($this->hora_inicio),
            'hora_fin' => AgendaService::formatTime($this->hora_fin),
        ];
    }
}
