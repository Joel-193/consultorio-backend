<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Requests\IndexPaymentRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\VoidPaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Payments (RF19–RF21) in cash or by bank transfer. They are never edited nor deleted:
 * a wrong payment is voided with its reason and registered again, so receipts never change.
 */
class PaymentController extends Controller
{
    /**
     * Relations shown with every payment.
     *
     * @var list<string>
     */
    private const array RELATIONS = ['patient', 'service', 'registradoPor', 'confirmadoPor', 'anuladoPor'];

    /**
     * List payments, most recent first, filtered by patient (RF20), state, method or period.
     */
    public function index(IndexPaymentRequest $request): AnonymousResourceCollection
    {
        $payments = Payment::query()
            ->with(self::RELATIONS)
            ->when($request->validated('search'), fn (Builder $query, string $search) => $query->where(
                fn (Builder $query) => $query->whereHas('patient', fn (Builder $patient) => $patient->search($search))
                    ->when(ctype_digit($search), fn (Builder $query) => $query->orWhere('numero_recibo', (int) $search)),
            ))
            ->when($request->validated('patient_id'), fn ($query, int $patientId) => $query->where('patient_id', $patientId))
            ->when($request->validated('consultation_id'), fn ($query, int $consultationId) => $query->where('consultation_id', $consultationId))
            ->when($request->validated('estado'), fn ($query, string $estado) => $query->where('estado', $estado))
            ->when($request->validated('metodo_pago'), fn ($query, string $metodo) => $query->where('metodo_pago', $metodo))
            ->when($request->validated('from'), fn ($query, string $from) => $query->where('fecha_pago', '>=', CarbonImmutable::parse($from)->startOfDay()))
            ->when($request->validated('to'), fn ($query, string $to) => $query->where('fecha_pago', '<', CarbonImmutable::parse($to)->addDay()->startOfDay()))
            ->when($request->sortColumn(), fn ($query, string $column) => $query->orderBy($column, $request->sortDirection()))
            ->orderByDesc('fecha_pago')
            ->orderByDesc('id')
            ->paginate($request->validated('per_page', 15))
            ->withQueryString();

        return PaymentResource::collection($payments);
    }

    /**
     * Register a payment (RF19) with the next receipt number. Cash is paid at once;
     * a transfer stays pending until the secretary confirms the money arrived.
     */
    public function store(StorePaymentRequest $request): JsonResponse
    {
        $data = $request->safe()->except('appointment_id');

        $payment = Payment::register([
            ...$data,
            'consultation_id' => $request->consultationId(),
            'estado' => PaymentMethod::from($data['metodo_pago']) === PaymentMethod::Efectivo ? PaymentStatus::Pagado : PaymentStatus::Pendiente,
            'fecha_pago' => now(),
            'registrado_por' => $request->user()->id,
        ]);

        return (new PaymentResource($payment->load(self::RELATIONS)))->response()->setStatusCode(201);
    }

    /**
     * Display the specified payment.
     */
    public function show(Payment $payment): PaymentResource
    {
        Gate::authorize('view', $payment);

        return new PaymentResource($payment->load(self::RELATIONS));
    }

    /**
     * Confirm that a pending transfer arrived: it becomes paid.
     */
    public function confirm(Request $request, Payment $payment): PaymentResource|JsonResponse
    {
        Gate::authorize('confirm', $payment);

        if ($payment->estado !== PaymentStatus::Pendiente) {
            return response()->json(['message' => 'Solo se puede confirmar una transferencia pendiente.'], 409);
        }

        $payment->confirm($request->user());

        return new PaymentResource($payment->load(self::RELATIONS));
    }

    /**
     * Void a payment with its reason. It keeps its receipt number, which is never reused.
     */
    public function void(VoidPaymentRequest $request, Payment $payment): PaymentResource|JsonResponse
    {
        if ($payment->estado === PaymentStatus::Anulado) {
            return response()->json(['message' => 'Este pago ya está anulado.'], 409);
        }

        $payment->void($request->user(), $request->validated('motivo_anulacion'));

        return new PaymentResource($payment->load(self::RELATIONS));
    }

    /**
     * Payment receipt as an A5 PDF. It is not an invoice (that needs SRI authorization);
     * a voided payment keeps its receipt, marked "ANULADO".
     */
    public function receipt(Payment $payment): Response
    {
        Gate::authorize('view', $payment);

        return Pdf::loadView('receipts.payment', [
            'payment' => $payment->load(self::RELATIONS),
            'consultorio' => config('consultorio'),
        ])
            ->setPaper('a5')
            ->stream("recibo-{$payment->formattedReceiptNumber()}.pdf");
    }
}
