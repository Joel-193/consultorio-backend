<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Services\ReportFunctions;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
    public function __invoke(Request $request, ReportFunctions $reports): JsonResponse
    {
        // Money totals are for the administrator and the physician only (B-08, provisional).
        abort_unless($request->user()->hasRole(UserRole::Admin, UserRole::Medico), 403, 'No tiene permiso para ver el resumen de ingresos.');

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
