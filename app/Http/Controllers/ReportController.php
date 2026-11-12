<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Http\Requests\PaymentsReportRequest;
use App\Models\Payment;
use App\Services\ReportFunctions;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Income report (RF24) of a month or a year: totals per day or per month, per payment
 * method and per service, without listing the payments (that is the payments list).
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
}
