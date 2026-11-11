<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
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
            'numero_recibo' => $this->formattedReceiptNumber(),
            'monto' => (float) $this->monto,
            'metodo_pago' => $this->metodo_pago,
            'referencia' => $this->referencia,
            'banco' => $this->banco,
            'estado' => $this->estado,
            'fecha_pago' => $this->fecha_pago,
            'observaciones' => $this->observaciones,
            'consultation_id' => $this->consultation_id,
            'patient' => $this->whenLoaded('patient', fn () => [
                'id' => $this->patient->id,
                'nombre_completo' => "{$this->patient->nombres} {$this->patient->apellidos}",
                'cedula' => $this->patient->cedula,
                'numero_historia' => $this->patient->numero_historia,
                'deleted_at' => $this->patient->deleted_at,
            ]),
            'service' => $this->whenLoaded('service', fn () => [
                'id' => $this->service->id,
                'nombre' => $this->service->nombre,
            ]),
            'registrado_por' => $this->whenLoaded('registradoPor', fn () => [
                'id' => $this->registradoPor->id,
                'nombre' => $this->registradoPor->nombre,
            ]),
            'confirmado_por' => $this->whenLoaded('confirmadoPor', fn () => $this->confirmadoPor ? [
                'id' => $this->confirmadoPor->id,
                'nombre' => $this->confirmadoPor->nombre,
            ] : null),
            'confirmado_en' => $this->confirmado_en,
            'anulado_por' => $this->whenLoaded('anuladoPor', fn () => $this->anuladoPor ? [
                'id' => $this->anuladoPor->id,
                'nombre' => $this->anuladoPor->nombre,
            ] : null),
            'anulado_en' => $this->anulado_en,
            'motivo_anulacion' => $this->motivo_anulacion,
            'created_at' => $this->created_at,
        ];
    }
}
