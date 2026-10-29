<?php

namespace App\Http\Controllers;

use App\Http\Requests\AvailableSlotsRequest;
use App\Services\AgendaService;
use Illuminate\Http\JsonResponse;

class AvailableSlotController extends Controller
{
    /**
     * Get the free start times of a day for booking an appointment. When the
     * clinic does not attend that day, the reason is returned in "mensaje".
     */
    public function __invoke(AvailableSlotsRequest $request, AgendaService $agenda): JsonResponse
    {
        $date = $request->selectedDate();

        return response()->json([
            'data' => [
                'fecha' => $date->toDateString(),
                'duracion_cita' => $agenda->appointmentDuration(),
                'horarios' => $agenda->availableSlots($date),
                'mensaje' => $agenda->closedDayReason($date),
            ],
        ]);
    }
}
