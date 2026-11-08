<?php

namespace App\Http\Resources;

use App\Models\ScheduleBlock;
use App\Services\AgendaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ScheduleBlock
 */
class ScheduleBlockResource extends JsonResource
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
            'tipo' => $this->tipo,
            'estado' => $this->status(),
            'fecha_inicio' => $this->fecha_inicio->toDateString(),
            'fecha_fin' => $this->fecha_fin->toDateString(),
            'dia_completo' => $this->isFullDay(),
            'hora_inicio' => $this->hora_inicio ? AgendaService::formatTime($this->hora_inicio) : null,
            'hora_fin' => $this->hora_fin ? AgendaService::formatTime($this->hora_fin) : null,
            'motivo' => $this->motivo,
            'citas_por_reprogramar' => $this->when(isset($this->citas_por_reprogramar), fn () => $this->citas_por_reprogramar),
            'registrado_por' => $this->whenLoaded('registradoPor', fn () => [
                'id' => $this->registradoPor->id,
                'nombre' => $this->registradoPor->nombre,
            ]),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
