<?php

namespace App\Http\Resources;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Services\AgendaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Appointment
 */
class AppointmentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fecha' => $this->fecha->toDateString(),
            'hora_inicio' => AgendaService::formatTime($this->hora_inicio),
            'hora_fin' => AgendaService::formatTime($this->hora_fin),
            'duracion_minutos' => $this->durationMinutes(),
            'consultation_type' => $this->whenLoaded('consultationType', fn () => $this->consultationType ? [
                'id' => $this->consultationType->id,
                'nombre' => $this->consultationType->nombre,
            ] : null),
            'motivo' => $this->motivo,
            'estado' => $this->estado,
            'observaciones' => $this->observaciones,
            'patient' => new PatientResource($this->whenLoaded('patient')),
            'registrado_por' => $this->whenLoaded('registradoPor', fn () => [
                'id' => $this->registradoPor->id,
                'nombre' => $this->registradoPor->nombre,
            ]),
            'consultation_id' => $this->when(
                $request->user()?->hasRole(UserRole::Medico) && $this->relationLoaded('consultation'),
                fn () => $this->consultation?->id,
            ),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
