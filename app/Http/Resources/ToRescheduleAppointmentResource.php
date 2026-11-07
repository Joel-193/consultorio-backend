<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * A pending appointment that the current agenda no longer allows, with the reason.
 */
class ToRescheduleAppointmentResource extends AppointmentResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'motivo_reprogramar' => $this->motivo_reprogramar,
        ];
    }
}
