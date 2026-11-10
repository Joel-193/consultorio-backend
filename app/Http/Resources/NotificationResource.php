<?php

namespace App\Http\Resources;

use App\Enums\UserRole;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A notification as seen by one recipient. The administrator has no access to
 * patients (LOPDP), so its affected appointments only carry id, date and time.
 * System notifications have no author (`creado_por` null); the pregnancy ones
 * carry `embarazo_id` and `patient_id` (only the physician receives them).
 *
 * @mixin Notification
 */
class NotificationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $seesPatients = $request->user()?->hasRole(UserRole::Medico, UserRole::Secretaria);

        return [
            'id' => $this->id,
            'tipo' => $this->tipo,
            'titulo' => $this->titulo,
            'mensaje' => $this->mensaje,
            'creado_por' => $this->creadoPor ? [
                'id' => $this->creadoPor->id,
                'nombre' => $this->creadoPor->nombre,
                'rol' => $this->creadoPor->rol,
            ] : null,
            'fecha' => $this->datos['fecha'],
            'citas' => array_map(fn (array $cita) => [
                'id' => $cita['id'],
                'fecha' => $cita['fecha'],
                'hora' => $cita['hora'],
                'hora_fin' => $cita['hora_fin'] ?? null,
                ...($seesPatients ? ['paciente' => $cita['paciente']] : []),
            ], $this->datos['citas']),
            'embarazo_id' => $this->when(isset($this->datos['embarazo_id']), fn () => $this->datos['embarazo_id']),
            'patient_id' => $this->when(isset($this->datos['patient_id']), fn () => $this->datos['patient_id']),
            'leida' => $this->leida_en !== null,
            'leida_en' => $this->leida_en,
            'created_at' => $this->created_at,
        ];
    }
}
