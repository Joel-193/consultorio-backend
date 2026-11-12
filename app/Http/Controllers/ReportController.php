<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Enums\ScheduleBlockType;
use App\Http\Requests\AvailabilityReportRequest;
use App\Http\Requests\PaymentsReportRequest;
use App\Models\Payment;
use App\Models\ScheduleBlock;
use App\Services\ReportFunctions;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Income report (RF24) of a month or a year: totals per day or per month, per payment
 * method and per service, without listing the payments (that is the payments list).
 * Availability of the agenda: shift hours lost to physician absences and clinic closures.
 */
class ReportController extends Controller
{
    /**
     * Income report of the requested month or year.
     */
    public function payments(PaymentsReportRequest $request, ReportFunctions $reports): JsonResponse
    {
        return response()->json(['data' => $this->incomeReport($request, $reports)]);
    }

    /**
     * Income report as an A4 PDF. With `sin_vacios=1` it leaves out the periods without any
     * payment (the totals do not change: those periods add zero).
     */
    public function paymentsPdf(PaymentsReportRequest $request, ReportFunctions $reports): Response
    {
        $report = $this->incomeReport($request, $reports);
        $name = $request->validated('period') === 'month' ? $request->from()->format('Y-m') : $request->from()->format('Y');

        if ($request->withoutEmpty()) {
            $report['filas'] = array_values(array_filter($report['filas'], fn (array $row): bool => self::hasPayments($row)));
        }

        return Pdf::loadView('reports.payments', [
            'reporte' => $report,
            'sin_vacios' => $request->withoutEmpty(),
            'impreso_por' => $request->user(),
            'consultorio' => config('consultorio'),
        ])
            ->setPaper('a4')
            ->stream("reporte-de-ingresos-{$name}.pdf");
    }

    /**
     * A period has payments when something was charged, is pending or was voided.
     *
     * @param  array<string, mixed>  $row
     */
    private static function hasPayments(array $row): bool
    {
        return $row['efectivo_cantidad'] + $row['transferencias_cantidad'] + $row['pendientes_cantidad'] + $row['anulados_cantidad'] > 0;
    }

    /**
     * @return array<string, mixed>
     */
    private function incomeReport(PaymentsReportRequest $request, ReportFunctions $reports): array
    {
        $from = $request->from();
        $to = $request->to();
        $rows = $reports->incomeByPeriod($from, $to, $request->grouping());

        $totals = [];
        foreach (array_keys($rows[0]) as $column) {
            if ($column !== 'periodo') {
                $sum = array_sum(array_column($rows, $column));
                $totals[$column] = in_array($column, ReportFunctions::MONEY, true) ? round($sum, 2) : (int) $sum;
            }
        }

        $byService = Payment::query()
            ->join('services', 'services.id', '=', 'payments.service_id')
            ->where('payments.estado', PaymentStatus::Pagado)
            ->whereDate('payments.fecha_pago', '>=', $from)
            ->whereDate('payments.fecha_pago', '<=', $to)
            ->groupBy('services.id', 'services.nombre')
            ->orderByRaw('sum(payments.monto) DESC')
            ->orderBy('services.nombre')
            ->selectRaw('services.id, services.nombre, count(*) AS cantidad, sum(payments.monto) AS total')
            ->toBase()
            ->get()
            ->map(fn (object $service): array => [
                'service_id' => $service->id,
                'servicio' => $service->nombre,
                'cantidad' => (int) $service->cantidad,
                'total' => (float) $service->total,
            ]);

        return [
            'periodo' => $request->validated('period'),
            'anio' => (int) $request->validated('year'),
            'mes' => $request->validated('period') === 'month' ? (int) $request->validated('month') : null,
            'desde' => $from->toDateString(),
            'hasta' => $to->toDateString(),
            'agrupacion' => $request->grouping(),
            'filas' => $rows,
            'totales' => $totals,
            'por_servicio' => $byService,
        ];
    }

    /**
     * Availability of the agenda of the requested month or year (administrator and physician).
     */
    public function availability(AvailabilityReportRequest $request, ReportFunctions $reports): JsonResponse
    {
        return response()->json(['data' => $this->availabilityReport($request, $reports)]);
    }

    /**
     * Availability report as an A4 PDF, with the list of absences and closures.
     */
    public function availabilityPdf(AvailabilityReportRequest $request, ReportFunctions $reports): Response
    {
        $name = $request->validated('period') === 'month' ? $request->from()->format('Y-m') : $request->from()->format('Y');

        return Pdf::loadView('reports.availability', [
            'reporte' => $this->availabilityReport($request, $reports),
            'impreso_por' => $request->user(),
            'consultorio' => config('consultorio'),
        ])
            ->setPaper('a4')
            ->stream("disponibilidad-de-la-agenda-{$name}.pdf");
    }

    /**
     * @return array<string, mixed>
     */
    private function availabilityReport(AvailabilityReportRequest $request, ReportFunctions $reports): array
    {
        $from = $request->from();
        $to = $request->to();
        $days = $reports->availability($from, $to, 'dia');
        $rows = $request->grouping() === 'dia' ? $days : $reports->availability($from, $to, 'mes');

        $blocks = ScheduleBlock::with('registradoPor')
            ->whereDate('fecha_inicio', '<=', $to)
            ->whereDate('fecha_fin', '>=', $from)
            ->orderBy('fecha_inicio')
            ->orderBy('id')
            ->get();

        $affectedByPeriod = [];
        foreach ($blocks as $block) {
            if ($block->fecha_inicio->betweenIncluded($from, $to)) {
                $key = $request->grouping() === 'dia' ? $block->fecha_inicio->toDateString() : $block->fecha_inicio->startOfMonth()->toDateString();
                $affectedByPeriod[$key] = ($affectedByPeriod[$key] ?? 0) + $block->citas_afectadas;
            }
        }

        $shift = round(array_sum(array_column($days, 'horas_turno')), 2);
        $closed = round(array_sum(array_column($days, 'horas_cierre')), 2);
        $absent = round(array_sum(array_column($days, 'horas_ausencia')), 2);
        $next = ScheduleBlock::where('tipo', ScheduleBlockType::AusenciaMedico)
            ->whereDate('fecha_fin', '>=', CarbonImmutable::today())
            ->orderBy('fecha_inicio')
            ->first();

        return [
            'periodo' => $request->validated('period'),
            'anio' => (int) $request->validated('year'),
            'mes' => $request->validated('period') === 'month' ? (int) $request->validated('month') : null,
            'desde' => $from->toDateString(),
            'hasta' => $to->toDateString(),
            'agrupacion' => $request->grouping(),
            'resumen' => [
                'horas_turno' => $shift,
                'horas_cierre' => $closed,
                'horas_ausencia' => $absent,
                'horas_disponibles' => round($shift - $closed - $absent, 2),
                'porcentaje_disponible' => $shift > 0 ? round(($shift - $closed - $absent) * 100 / $shift, 1) : null,
                'ausencias' => $blocks->where('tipo', ScheduleBlockType::AusenciaMedico)->count(),
                'cierres' => $blocks->where('tipo', ScheduleBlockType::CierreConsultorio)->count(),
                'citas_afectadas' => array_sum($affectedByPeriod),
            ],
            'filas' => array_map(fn (array $row): array => [...$row, 'citas_afectadas' => $affectedByPeriod[$row['periodo']] ?? 0], $rows),
            'dias' => $days,
            'bloqueos' => $blocks->map(fn (ScheduleBlock $block): array => [
                'id' => $block->id,
                'tipo' => $block->tipo,
                'fecha_inicio' => $block->fecha_inicio->toDateString(),
                'fecha_fin' => $block->fecha_fin->toDateString(),
                'hora_inicio' => $block->hora_inicio ? substr($block->hora_inicio, 0, 5) : null,
                'hora_fin' => $block->hora_fin ? substr($block->hora_fin, 0, 5) : null,
                'motivo' => $block->motivo,
                'horas_perdidas' => $reports->blockHours($block->id, $from, $to),
                'citas_afectadas' => $block->citas_afectadas,
                'registrado_por' => $block->registradoPor?->nombre,
            ])->values(),
            'proxima_ausencia' => $next ? [
                'fecha_inicio' => $next->fecha_inicio->toDateString(),
                'fecha_fin' => $next->fecha_fin->toDateString(),
                'hora_inicio' => $next->hora_inicio ? substr($next->hora_inicio, 0, 5) : null,
                'hora_fin' => $next->hora_fin ? substr($next->hora_fin, 0, 5) : null,
                'motivo' => $next->motivo,
            ] : null,
        ];
    }
}
