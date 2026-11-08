<?php

namespace App\Http\Controllers;

use App\Http\Requests\AvailableSlotsRequest;
use App\Services\AgendaService;
use Illuminate\Http\JsonResponse;

class AvailableSlotController extends Controller
{
    /**
     * Get the free start times and free ranges of a day for booking an appointment. When
     * the clinic does not attend that day, the reason is returned in "mensaje". With
     * ignore_appointment_id, that appointment's own range counts as free (rescheduling).
     */
    public function __invoke(AvailableSlotsRequest $request, AgendaService $agenda): JsonResponse
    {
        $date = $request->selectedDate();
        $ignoring = $request->ignoredAppointment();

        return response()->json([
            'data' => [
                'fecha' => $date->toDateString(),
                'duracion_cita' => $agenda->appointmentDuration(),
                'paso_minutos' => AgendaService::PASO_MINUTOS,
                'duracion_minima' => AgendaService::DURACION_MINIMA,
                'horarios' => $agenda->availableSlots($date, $ignoring),
                'intervalos' => array_map(fn (array $interval) => [
                    'inicio' => AgendaService::formatMinutes($interval[0]),
                    'fin' => AgendaService::formatMinutes($interval[1]),
                ], $agenda->freeIntervals($date, $ignoring)),
                'mensaje' => $agenda->closedDayReason($date),
            ],
        ]);
    }
}
