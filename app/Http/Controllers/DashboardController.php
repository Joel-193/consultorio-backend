<?php

namespace App\Http\Controllers;

use App\Services\ReportFunctions;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

/**
 * Dashboard summary (RF25) for every role: counters of today and of the month,
 * appointments of the month per state and the income of the last six months. Only
 * totals: no patient nor clinical data.
 */
class DashboardController extends Controller
{
    /**
     * Summary of today.
     */
    public function __invoke(ReportFunctions $reports): JsonResponse
    {
        $today = CarbonImmutable::today();
        $monthStart = $today->startOfMonth();

        return response()->json(['data' => [
            'fecha' => $today->toDateString(),
            'resumen' => $reports->dashboardSummary($today),
            'citas_por_estado_mes' => $reports->appointmentsByState($monthStart, $today->endOfMonth()),
            'ingresos_ultimos_meses' => array_map(
                fn (array $row): array => ['periodo' => $row['periodo'], 'total_cobrado' => $row['total_cobrado']],
                $reports->incomeByPeriod($monthStart->subMonths(5), $today, 'mes'),
            ),
        ]]);
    }
}
