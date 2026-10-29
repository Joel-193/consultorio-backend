<?php

namespace App\Http\Resources;

use App\Models\MedicalHistory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MedicalHistory
 */
class MedicalHistoryResource extends JsonResource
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
            'patient_id' => $this->patient_id,
            'menarquia' => $this->menarquia,
            'ciclos' => $this->ciclos,
            'gestas' => $this->gestas,
            'partos' => $this->partos,
            'abortos' => $this->abortos,
            'cesareas' => $this->cesareas,
            'fum' => $this->fum?->toDateString(),
            'metodo_anticonceptivo' => $this->metodo_anticonceptivo,
            'ultimo_pap' => $this->ultimo_pap?->toDateString(),
            'alergias' => $this->alergias,
            'antecedentes_patologicos' => $this->antecedentes_patologicos,
            'antecedentes_familiares' => $this->antecedentes_familiares,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
