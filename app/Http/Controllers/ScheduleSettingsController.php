<?php

namespace App\Http\Controllers;

use App\Models\BusinessHour;
use App\Models\ScheduleBlock;
use App\Services\AgendaService;
use Illuminate\Http\JsonResponse;

/**
 * Agenda limits defined once in the backend, so the forms use the same values the API validates.
 */
class ScheduleSettingsController extends Controller
{
    public function __invoke(AgendaService $agenda): JsonResponse
    {
        return response()->json([
            'data' => [
                'max_turnos_por_dia' => BusinessHour::MAX_TURNOS_POR_DIA,
                'max_duracion_bloqueo_medico_meses' => ScheduleBlock::MAX_DURACION_BLOQUEO_MEDICO_MESES,
                'paso_minutos' => AgendaService::PASO_MINUTOS,
                'duracion_minima' => AgendaService::DURACION_MINIMA,
                'duracion_cita' => $agenda->appointmentDuration(),
            ],
        ]);
    }
}
