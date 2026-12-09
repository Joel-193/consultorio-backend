<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Http\Requests\CashClosingRequest;
use App\Http\Requests\CloseCashRequest;
use App\Http\Resources\PaymentResource;
use App\Models\CashClosing;
use App\Models\Payment;
use App\Services\ReportFunctions;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

/**
 * Daily cash closing: the payments registered on a day, with separate totals for cash
 * (what must be in the till), confirmed and pending transfers, and voided payments,
 * which never add up. The secretary closes the till to keep a snapshot of the totals
 * (`sp_cerrar_caja`) and prints it to hand over the cash.
 */
class CashClosingController extends Controller
{
    /**
     * Cash closing of the requested day (today by default).
     */
    public function show(CashClosingRequest $request): JsonResponse
    {
        return $this->response($this->day($request), $this->seesPayments($request));
    }

    /**
     * Close the till of the day: saves the snapshot of its totals, replacing an earlier one.
     */
    public function store(CloseCashRequest $request, ReportFunctions $reports): JsonResponse
    {
        $date = $this->day($request);
        $reports->closeCash($date, $request->user());

        return $this->response($date);
    }

    /**
     * Cash closing of the day as an A4 PDF, with the signatures of who hands over and who receives the cash.
     */
    public function pdf(CashClosingRequest $request): Response
    {
        $date = $this->day($request);

        $closing = $this->closing($date);

        return Pdf::loadView('reports.cash-closing', [
            ...$closing,
            'pagos' => $this->seesPayments($request) ? $closing['pagos'] : null,
            'cierre' => $this->snapshot($date),
            'impreso_por' => $request->user(),
            'consultorio' => config('consultorio'),
        ])
            ->setPaper('a4')
            ->stream("cierre-de-caja-{$date->toDateString()}.pdf");
    }

    private function day(FormRequest $request): CarbonImmutable
    {
        return CarbonImmutable::parse($request->validated('date') ?? today()->toDateString());
    }

    /**
     * Only the secretary sees the payments of the day; the administrator sees the totals (B-15, provisional).
     */
    private function seesPayments(FormRequest $request): bool
    {
        return $request->user()->hasRole(UserRole::Secretaria);
    }

    private function response(CarbonImmutable $date, bool $withPayments = true): JsonResponse
    {
        $closing = $this->closing($date);
        $snapshot = $this->snapshot($date);

        return response()->json(['data' => [
            ...$closing,
            'pagos' => $withPayments ? PaymentResource::collection($closing['pagos']) : [],
            'cierre' => $snapshot ? [
                'cerrado_por' => ['id' => $snapshot->cerradoPor->id, 'nombre' => $snapshot->cerradoPor->nombre],
                'cerrado_en' => $snapshot->cerrado_en,
                'total_cobrado' => (float) $snapshot->total_cobrado,
                'efectivo_total' => (float) $snapshot->efectivo_total,
                'desactualizado' => $this->isOutdated($snapshot, $closing),
            ] : null,
        ]]);
    }

    /**
     * Totals and payments of the day.
     *
     * @return array{fecha: string, efectivo: array{cantidad: int, total: float}, transferencias_confirmadas: array{cantidad: int, total: float}, transferencias_pendientes: array{cantidad: int, total: float}, anulados: array{cantidad: int, total: float}, total_cobrado: float, pagos: Collection<int, Payment>}
     */
    private function closing(CarbonImmutable $date): array
    {
        $payments = Payment::query()
            ->with(['patient', 'service', 'registradoPor', 'confirmadoPor', 'anuladoPor'])
            ->where('fecha_pago', '>=', $date->startOfDay())
            ->where('fecha_pago', '<', $date->addDay()->startOfDay())
            ->orderBy('fecha_pago')
            ->orderBy('id')
            ->get();

        $active = $payments->where('estado', '!==', PaymentStatus::Anulado);
        $cash = $active->where('metodo_pago', PaymentMethod::Efectivo);
        $confirmed = $active->where('metodo_pago', PaymentMethod::Transferencia)->where('estado', PaymentStatus::Pagado);
        $pending = $active->where('estado', PaymentStatus::Pendiente);

        return [
            'fecha' => $date->toDateString(),
            'efectivo' => $this->summary($cash),
            'transferencias_confirmadas' => $this->summary($confirmed),
            'transferencias_pendientes' => $this->summary($pending),
            'anulados' => $this->summary($payments->where('estado', PaymentStatus::Anulado)),
            'total_cobrado' => $this->total($cash->merge($confirmed)),
            'pagos' => $payments,
        ];
    }

    private function snapshot(CarbonImmutable $date): ?CashClosing
    {
        return CashClosing::with('cerradoPor')->where('fecha', $date->toDateString())->first();
    }

    /**
     * The day changed after closing (a payment was registered, confirmed or voided):
     * the till has to be closed again.
     *
     * @param  array{efectivo: array{cantidad: int, total: float}, transferencias_confirmadas: array{cantidad: int, total: float}, transferencias_pendientes: array{cantidad: int, total: float}, anulados: array{cantidad: int, total: float}}  $closing
     */
    private function isOutdated(CashClosing $snapshot, array $closing): bool
    {
        return [
            $snapshot->efectivo_cantidad, (float) $snapshot->efectivo_total,
            $snapshot->transferencias_cantidad, (float) $snapshot->transferencias_total,
            $snapshot->pendientes_cantidad, $snapshot->anulados_cantidad,
        ] !== [
            $closing['efectivo']['cantidad'], (float) $closing['efectivo']['total'],
            $closing['transferencias_confirmadas']['cantidad'], (float) $closing['transferencias_confirmadas']['total'],
            $closing['transferencias_pendientes']['cantidad'], $closing['anulados']['cantidad'],
        ];
    }

    /**
     * @param  Collection<int, Payment>  $payments
     * @return array{cantidad: int, total: float}
     */
    private function summary(Collection $payments): array
    {
        return ['cantidad' => $payments->count(), 'total' => $this->total($payments)];
    }

    /**
     * Sum in cents so the total never drifts with floating point.
     *
     * @param  Collection<int, Payment>  $payments
     */
    private function total(Collection $payments): float
    {
        return $payments->sum(fn (Payment $payment) => (int) round((float) $payment->monto * 100)) / 100;
    }
}
