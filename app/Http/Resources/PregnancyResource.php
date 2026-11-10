<?php

namespace App\Http\Resources;

use App\Enums\PregnancyStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PregnancyResource extends JsonResource
{
    /**
     * Transform the resource into an array. `semanas_actuales` is only given
     * for an ongoing pregnancy; the controls only in the detail.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fum' => $this->fum->toDateString(),
            'fpp' => $this->fpp->toDateString(),
            'semanas_actuales' => $this->estado === PregnancyStatus::EnCurso ? $this->weeksOn() : null,
            'estado' => $this->estado,
            'motivo_cierre' => $this->motivo_cierre,
            'fecha_cierre' => $this->fecha_cierre?->toDateString(),
            'observaciones_cierre' => $this->observaciones_cierre,
            'semanas_al_cierre' => $this->fecha_cierre ? $this->weeksOn($this->fecha_cierre) : null,
            'sin_cierre_hace_mucho' => $this->isProbablyAbandoned(),
            'riesgo' => $this->riesgo,
            'observaciones' => $this->observaciones,
            'patient' => $this->whenLoaded('patient', fn () => [
                'id' => $this->patient->id,
                'nombre_completo' => "{$this->patient->nombres} {$this->patient->apellidos}",
                'numero_historia' => $this->patient->numero_historia,
                'deleted_at' => $this->patient->deleted_at,
            ]),
            'controles_count' => $this->whenCounted('prenatalControls'),
            'controles' => PrenatalControlResource::collection($this->whenLoaded('prenatalControls')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
