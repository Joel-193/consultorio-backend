<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PrenatalControlResource extends JsonResource
{
    /**
     * Transform the resource into an array. Decimal measurements are sent as numbers.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pregnancy_id' => $this->pregnancy_id,
            'consultation_id' => $this->consultation_id,
            'fecha' => $this->fecha->toDateString(),
            'semanas_gestacion' => $this->semanas_gestacion,
            'peso' => $this->peso === null ? null : (float) $this->peso,
            'presion_sistolica' => $this->presion_sistolica,
            'presion_diastolica' => $this->presion_diastolica,
            'altura_uterina' => $this->altura_uterina === null ? null : (float) $this->altura_uterina,
            'fcf' => $this->fcf,
            'movimientos_fetales' => $this->movimientos_fetales,
            'edema' => $this->edema,
            'observaciones' => $this->observaciones,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
