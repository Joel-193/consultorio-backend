<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Http\Requests\AgendaRequest;
use App\Http\Requests\IndexAppointmentRequest;
use App\Http\Requests\StoreAppointmentRequest;
use App\Http\Requests\UpdateAppointmentRequest;
use App\Http\Requests\UpdateAppointmentStatusRequest;
use App\Http\Resources\AppointmentResource;
use App\Http\Resources\BusinessHourResource;
use App\Http\Resources\ScheduleBlockResource;
use App\Http\Resources\ToRescheduleAppointmentResource;
use App\Models\Appointment;
use App\Models\BusinessHour;
use App\Models\ScheduleBlock;
use App\Services\AgendaService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    /**
     * List the pending appointments that the current business hours or blocks no longer
     * allow, so the secretary can reschedule them (RF26–RF27).
     */
    public function toReschedule(AgendaService $agenda): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Appointment::class);

        return ToRescheduleAppointmentResource::collection($agenda->appointmentsToReschedule());
    }

    /**
     * List appointments filtered by date, range, status or patient (RF17), sorted by
     * date or status with time and id as tiebreakers so pagination is stable.
     */
    public function index(IndexAppointmentRequest $request): AnonymousResourceCollection
    {
        $appointments = Appointment::with(['patient', ...$this->clinicalRelations($request)])
            ->when($request->validated('date'), fn ($query, string $date) => $query->whereDate('fecha', $date))
            ->when($request->validated('from'), fn ($query, string $from) => $query->whereDate('fecha', '>=', $from))
            ->when($request->validated('to'), fn ($query, string $to) => $query->whereDate('fecha', '<=', $to))
            ->when($request->validated('status'), fn ($query, string $status) => $query->where('estado', $status))
            ->when($request->validated('patient_id'), fn ($query, int $patientId) => $query->where('patient_id', $patientId))
            ->when($request->sortColumn() === 'estado', fn ($query) => $query->orderBy('estado', $request->sortDirection()))
            ->orderBy('fecha', $request->dateDirection())
            ->orderBy('hora', $request->dateDirection())
            ->orderBy('id', $request->dateDirection())
            ->paginate($request->validated('per_page', 15))
            ->withQueryString();

        return AppointmentResource::collection($appointments);
    }

    /**
     * Get the calendar of a date range: appointments (except cancelled ones),
     * blocked periods and business hours (RF18).
     */
    public function agenda(AgendaRequest $request, AgendaService $agenda): JsonResponse
    {
        $appointments = Appointment::with(['patient', ...$this->clinicalRelations($request)])
            ->whereDate('fecha', '>=', $request->from())
            ->whereDate('fecha', '<=', $request->to())
            ->where('estado', '!=', AppointmentStatus::Cancelada)
            ->orderBy('fecha')
            ->orderBy('hora')
            ->get();

        $blocks = ScheduleBlock::overlappingDates($request->from(), $request->to())->orderBy('fecha_inicio')->get();

        return response()->json([
            'data' => [
                'desde' => $request->from()->toDateString(),
                'hasta' => $request->to()->toDateString(),
                'duracion_cita' => $agenda->appointmentDuration(),
                'horarios' => BusinessHourResource::collection(BusinessHour::orderBy('dia_semana')->orderBy('hora_inicio')->get()),
                'citas' => AppointmentResource::collection($appointments),
                'bloqueos' => ScheduleBlockResource::collection($blocks),
            ],
        ]);
    }

    /**
     * Schedule a new appointment (RF14).
     */
    public function store(StoreAppointmentRequest $request): AppointmentResource
    {
        $appointment = $this->saveSlot(fn () => $request->user()->appointmentsRegistered()->create($request->validated()));

        return new AppointmentResource($appointment->load('patient'));
    }

    /**
     * Display the specified appointment.
     */
    public function show(Request $request, Appointment $appointment): AppointmentResource
    {
        Gate::authorize('view', $appointment);

        return new AppointmentResource($appointment->load(['patient', 'registradoPor', ...$this->clinicalRelations($request)]));
    }

    /**
     * Reschedule the appointment or edit its notes (RF15).
     */
    public function update(UpdateAppointmentRequest $request, Appointment $appointment): AppointmentResource
    {
        $this->saveSlot(fn () => $appointment->update($request->validated()));

        return new AppointmentResource($appointment->load('patient'));
    }

    /**
     * Mark the appointment as attended, no-show or cancelled (RF16).
     */
    public function updateStatus(UpdateAppointmentStatusRequest $request, Appointment $appointment): AppointmentResource
    {
        $appointment->update($request->validated());

        return new AppointmentResource($appointment->load(['patient', ...$this->clinicalRelations($request)]));
    }

    /**
     * Relations only the physician may see: the linked consultation's id,
     * loaded up front so lists do not query it once per appointment.
     *
     * @return list<string>
     */
    private function clinicalRelations(Request $request): array
    {
        return $request->user()->hasRole(UserRole::Medico) ? ['consultation:id,appointment_id'] : [];
    }

    /**
     * Run a write that may hit the one-scheduled-appointment-per-slot index when
     * two users book the same slot at the same time.
     *
     * @template TResult
     *
     * @param  callable(): TResult  $write
     * @return TResult
     */
    private function saveSlot(callable $write): mixed
    {
        try {
            return $write();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['hora' => 'Ese horario acaba de ser ocupado por otra cita.']);
        }
    }
}
