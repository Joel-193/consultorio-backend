<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Requests\CashClosingRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

/**
 * Daily cash closing: the payments registered on a day, with separate totals for cash
 * (what must be in the till), confirmed and pending transfers, and voided payments,
 * which never add up.
 */
class CashClosingController extends Controller
{
    /**
     * Cash closing of the requested day (today by default).
     */
    public function __invoke(CashClosingRequest $request): JsonResponse
    {
        $date = $request->validated('date') ?? today()->toDateString();

        $payments = Payment::query()
            ->with(['patient', 'service', 'registradoPor', 'confirmadoPor', 'anuladoPor'])
            ->whereDate('fecha_pago', $date)
            ->orderBy('fecha_pago')
            ->orderBy('id')
            ->get();

        $active = $payments->where('estado', '!==', PaymentStatus::Anulado);
        $cash = $active->where('metodo_pago', PaymentMethod::Efectivo);
        $confirmed = $active->where('metodo_pago', PaymentMethod::Transferencia)->where('estado', PaymentStatus::Pagado);
        $pending = $active->where('estado', PaymentStatus::Pendiente);

        return response()->json(['data' => [
            'fecha' => $date,
            'efectivo' => $this->summary($cash),
            'transferencias_confirmadas' => $this->summary($confirmed),
            'transferencias_pendientes' => $this->summary($pending),
            'anulados' => $this->summary($payments->where('estado', PaymentStatus::Anulado)),
            'total_cobrado' => $this->total($cash->merge($confirmed)),
            'pagos' => PaymentResource::collection($payments),
        ]]);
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
