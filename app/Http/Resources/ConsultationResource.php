<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConsultationResource extends JsonResource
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
            'motivo' => $this->motivo,
            'examen_fisico' => $this->examen_fisico,
            'diagnostico' => $this->diagnostico,
            'cie10' => $this->cie10,
            'tratamiento' => $this->tratamiento,
            'indicaciones' => $this->indicaciones,
            'appointment_id' => $this->appointment_id,
            'patient' => $this->whenLoaded('patient', fn () => [
                'id' => $this->patient->id,
                'nombre_completo' => "{$this->patient->nombres} {$this->patient->apellidos}",
                'numero_historia' => $this->patient->numero_historia,
                'deleted_at' => $this->patient->deleted_at,
            ]),
            'medico' => $this->whenLoaded('medico', fn () => [
                'id' => $this->medico->id,
                'nombre' => $this->medico->nombre,
            ]),
            'estado_pago' => $this->whenLoaded('payments', fn () => $this->paymentStatus()),
            'control_prenatal' => $this->whenLoaded('prenatalControl', fn () => $this->prenatalControl ? new PrenatalControlResource($this->prenatalControl) : null),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
