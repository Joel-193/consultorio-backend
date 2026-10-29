<?php

namespace App\Http\Resources;

use App\Models\BusinessHour;
use App\Services\AgendaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin BusinessHour
 */
class BusinessHourResource extends JsonResource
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
            'dia_semana' => $this->dia_semana,
            'dia' => $this->nombreDia(),
            'hora_inicio' => AgendaService::formatTime($this->hora_inicio),
            'hora_fin' => AgendaService::formatTime($this->hora_fin),
        ];
    }
}
