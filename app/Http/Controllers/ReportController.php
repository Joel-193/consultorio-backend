<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Enums\ScheduleBlockType;
use App\Http\Requests\AppointmentsReportRequest;
use App\Http\Requests\AvailabilityReportRequest;
use App\Http\Requests\PatientsReportRequest;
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
 * Patients report (RF22) and appointments report (RF23): totals per day or per month,
 * without listing patients nor appointments.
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
            ->where('payments.fecha_pago', '>=', $from->startOfDay())
            ->where('payments.fecha_pago', '<', $to->addDay()->startOfDay())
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
     * Patients registered in the requested month or year, the running total and the
     * distribution of the active patients by marital status and age (RF22).
     */
    public function patients(PatientsReportRequest $request, ReportFunctions $reports): JsonResponse
    {
        return response()->json(['data' => $this->patientsReport($request, $reports)]);
    }

    /**
     * Patients report as an A4 PDF. With `sin_vacios=1` it leaves out the periods where nobody registered.
     */
    public function patientsPdf(PatientsReportRequest $request, ReportFunctions $reports): Response
    {
        $report = $this->patientsReport($request, $reports);
        $name = $request->validated('period') === 'month' ? $request->from()->format('Y-m') : $request->from()->format('Y');

        if ($request->withoutEmpty()) {
            $report['filas'] = array_values(array_filter($report['filas'], fn (array $row): bool => $row['nuevos'] > 0));
        }

        return Pdf::loadView('reports.patients', [
            'reporte' => $report,
            'sin_vacios' => $request->withoutEmpty(),
            'impreso_por' => $request->user(),
            'consultorio' => config('consultorio'),
        ])
            ->setPaper('a4')
            ->stream("reporte-de-pacientes-{$name}.pdf");
    }

    /**
     * @return array<string, mixed>
     */
    private function patientsReport(PatientsReportRequest $request, ReportFunctions $reports): array
    {
        $from = $request->from();
        $to = $request->to();
        $rows = $reports->patientsByPeriod($from, $to, $request->grouping());
        $distribution = $reports->patientsDistribution($to);

        return [
            'periodo' => $request->validated('period'),
            'anio' => (int) $request->validated('year'),
            'mes' => $request->validated('period') === 'month' ? (int) $request->validated('month') : null,
            'desde' => $from->toDateString(),
            'hasta' => $to->toDateString(),
            'agrupacion' => $request->grouping(),
            'filas' => $rows,
            'totales' => [
                'nuevos' => array_sum(array_column($rows, 'nuevos')),
                'total_activos' => (int) end($rows)['acumulados'],
            ],
            'por_estado_civil' => $distribution['estado_civil'],
            'por_edad' => $distribution['edad'],
        ];
    }

    /**
     * Appointments of the requested month or year per state and per consultation type (RF23).
     */
    public function appointments(AppointmentsReportRequest $request, ReportFunctions $reports): JsonResponse
    {
        return response()->json(['data' => $this->appointmentsReport($request, $reports)]);
    }

    /**
     * Appointments report as an A4 PDF. With `sin_vacios=1` it leaves out the periods without appointments.
     */
    public function appointmentsPdf(AppointmentsReportRequest $request, ReportFunctions $reports): Response
    {
        $report = $this->appointmentsReport($request, $reports);
        $name = $request->validated('period') === 'month' ? $request->from()->format('Y-m') : $request->from()->format('Y');

        if ($request->withoutEmpty()) {
            $report['filas'] = array_values(array_filter($report['filas'], fn (array $row): bool => $row['total'] > 0));
        }

        return Pdf::loadView('reports.appointments', [
            'reporte' => $report,
            'sin_vacios' => $request->withoutEmpty(),
            'impreso_por' => $request->user(),
            'consultorio' => config('consultorio'),
        ])
            ->setPaper('a4')
            ->stream("reporte-de-citas-{$name}.pdf");
    }

    /**
     * No-show rate: of the appointments already resolved (attended or no-show), the share that did not
     * show up. Scheduled ones are still pending and cancelled ones were never due, so neither counts.
     * `null` when nothing was resolved yet.
     */
    private static function noShowRate(int $attended, int $noShow): ?float
    {
        return $attended + $noShow > 0 ? round($noShow * 100 / ($attended + $noShow), 1) : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function appointmentsReport(AppointmentsReportRequest $request, ReportFunctions $reports): array
    {
        $from = $request->from();
        $to = $request->to();
        $rows = $reports->appointmentsByPeriod($from, $to, $request->grouping());

        $totals = [];
        foreach (['programadas', 'atendidas', 'no_asistio', 'canceladas', 'total'] as $column) {
            $totals[$column] = array_sum(array_column($rows, $column));
        }
        $totals['tasa_inasistencia'] = self::noShowRate($totals['atendidas'], $totals['no_asistio']);

        return [
            'periodo' => $request->validated('period'),
            'anio' => (int) $request->validated('year'),
            'mes' => $request->validated('period') === 'month' ? (int) $request->validated('month') : null,
            'desde' => $from->toDateString(),
            'hasta' => $to->toDateString(),
            'agrupacion' => $request->grouping(),
            'filas' => $rows,
            'totales' => $totals,
            'por_tipo' => array_map(
                fn (array $type): array => [...$type, 'tasa_inasistencia' => self::noShowRate($type['atendidas'], $type['no_asistio'])],
                $reports->appointmentsByType($from, $to),
            ),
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
            ->where('fecha_inicio', '<=', $to->toDateString())
            ->where('fecha_fin', '>=', $from->toDateString())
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
            ->where('fecha_fin', '>=', CarbonImmutable::today()->toDateString())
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
