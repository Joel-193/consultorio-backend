<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Http\Requests\IndexConsultationRequest;
use App\Http\Requests\StoreConsultationRequest;
use App\Http\Requests\UpdateConsultationRequest;
use App\Http\Resources\ConsultationResource;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Consultation;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Consultations (RF10–RF13). They are never deleted: mistakes are corrected
 * by their author and every correction is kept in the audit log.
 */
class ConsultationController extends Controller
{
    /**
     * List consultations of a period or patient, most recent first.
     */
    public function index(IndexConsultationRequest $request): AnonymousResourceCollection
    {
        $consultations = Consultation::query()
            ->when($request->validated('patient_id'), fn ($query, int $patientId) => $query->where('patient_id', $patientId))
            ->when($request->validated('from'), fn ($query, string $from) => $query->whereDate('fecha', '>=', $from))
            ->when($request->validated('to'), fn ($query, string $to) => $query->whereDate('fecha', '<=', $to));

        return $this->paginated($consultations, $request);
    }

    /**
     * List the clinical history of consultations of a patient (RF12), also
     * for a deleted patient, whose clinical records are kept.
     */
    public function forPatient(IndexConsultationRequest $request, Patient $patient): AnonymousResourceCollection
    {
        return $this->paginated($patient->consultations()->getQuery(), $request);
    }

    /**
     * Register a new consultation (RF10, RF11, RF13). A scheduled appointment
     * linked to it is marked as attended in the same transaction.
     */
    public function store(StoreConsultationRequest $request): ConsultationResource
    {
        $data = $request->validated();

        try {
            $consultation = DB::transaction(function () use ($data, $request): Consultation {
                $appointment = isset($data['appointment_id']) ? Appointment::find($data['appointment_id']) : null;

                if ($appointment?->estado === AppointmentStatus::Programada) {
                    $appointment->update(['estado' => AppointmentStatus::Atendida]);
                }

                $consultation = Consultation::create([
                    ...Arr::except($data, 'control_prenatal'),
                    'fecha' => $appointment?->fecha->toDateString() ?? $data['fecha'] ?? today()->toDateString(),
                    'medico_id' => $request->user()->id,
                ]);

                // Validated in the request: the patient has an ongoing pregnancy and the date falls within it.
                if (isset($data['control_prenatal'])) {
                    $request->ongoingPregnancy()->prenatalControls()->create([
                        ...$data['control_prenatal'],
                        'consultation_id' => $consultation->id,
                        'fecha' => $consultation->fecha->toDateString(),
                    ]);
                }

                return $consultation;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['appointment_id' => StoreConsultationRequest::APPOINTMENT_TAKEN_MESSAGE]);
        }

        return new ConsultationResource($consultation->load(['patient', 'medico', 'prenatalControl', 'payments']));
    }

    /**
     * Display the specified consultation.
     */
    public function show(Request $request, Consultation $consultation): ConsultationResource
    {
        Gate::authorize('view', $consultation);
        AuditLog::record('ver', $consultation, $request);

        return new ConsultationResource($consultation->load(['patient', 'medico', 'prenatalControl', 'payments']));
    }

    /**
     * Correct the clinical fields of a consultation, recording who changed
     * what, when, and the previous values in the audit log.
     */
    public function update(UpdateConsultationRequest $request, Consultation $consultation): ConsultationResource
    {
        $consultation->fill($request->validated());

        AuditLog::saveAudited($consultation, $request);

        return new ConsultationResource($consultation->load(['patient', 'medico', 'prenatalControl', 'payments']));
    }

    /**
     * Paginate consultations, most recent first, with id as tiebreaker.
     *
     * @param  Builder<Consultation>  $query
     */
    private function paginated(Builder $query, IndexConsultationRequest $request): AnonymousResourceCollection
    {
        $consultations = $query->with(['patient', 'medico', 'payments'])
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate($request->validated('per_page', 15))
            ->withQueryString();

        return ConsultationResource::collection($consultations);
    }
}
