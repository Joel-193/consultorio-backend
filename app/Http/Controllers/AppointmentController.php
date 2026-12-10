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
use App\Services\AppointmentNotifier;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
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
        $appointments = Appointment::with(['patient', 'consultationType', ...$this->clinicalRelations($request)])
            ->when($request->validated('date'), fn ($query, string $date) => $query->where('fecha', $date))
            ->when($request->validated('from'), fn ($query, string $from) => $query->where('fecha', '>=', $from))
            ->when($request->validated('to'), fn ($query, string $to) => $query->where('fecha', '<=', $to))
            ->when($request->validated('status'), fn ($query, string $status) => $query->where('estado', $status))
            ->when($request->validated('patient_id'), fn ($query, int $patientId) => $query->where('patient_id', $patientId))
            ->when($request->sortColumn() === 'estado', fn ($query) => $query->orderBy('estado', $request->sortDirection()))
            ->orderBy('fecha', $request->dateDirection())
            ->orderBy('hora_inicio', $request->dateDirection())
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
        $appointments = Appointment::with(['patient', 'consultationType', ...$this->clinicalRelations($request)])
            ->where('fecha', '>=', $request->from())
            ->where('fecha', '<=', $request->to())
            ->where('estado', '!=', AppointmentStatus::Cancelada)
            ->orderBy('fecha')
            ->orderBy('hora_inicio')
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
    public function store(StoreAppointmentRequest $request, AgendaService $agenda, AppointmentNotifier $notifier): AppointmentResource
    {
        $data = $request->validated();
        $appointment = $this->saveSlot($agenda, $data['fecha'], $data, null, fn () => $request->user()->appointmentsRegistered()->create($data));
        $notifier->notify($request->user(), $appointment);

        return new AppointmentResource($appointment->load(['patient', 'consultationType']));
    }

    /**
     * Display the specified appointment.
     */
    public function show(Request $request, Appointment $appointment): AppointmentResource
    {
        Gate::authorize('view', $appointment);

        return new AppointmentResource($appointment->load(['patient', 'registradoPor', 'consultationType', ...$this->clinicalRelations($request)]));
    }

    /**
     * Reschedule the appointment or edit its notes (RF15).
     */
    public function update(UpdateAppointmentRequest $request, Appointment $appointment, AgendaService $agenda, AppointmentNotifier $notifier): AppointmentResource
    {
        $data = $request->validated();
        $movesRange = isset($data['fecha']) || isset($data['hora_inicio']);
        $fecha = $data['fecha'] ?? $appointment->fecha->toDateString();
        $this->saveSlot($agenda, $fecha, $movesRange ? $data + ['hora_inicio' => $appointment->hora_inicio, 'hora_fin' => $appointment->hora_fin] : null, $appointment, fn () => $appointment->update($data));

        if ($movesRange) {
            $notifier->notify($request->user(), $appointment, rescheduled: true);
        }

        return new AppointmentResource($appointment->load(['patient', 'consultationType']));
    }

    /**
     * Mark the appointment as attended, no-show or cancelled (RF16).
     */
    public function updateStatus(UpdateAppointmentStatusRequest $request, Appointment $appointment): AppointmentResource
    {
        $appointment->update($request->validated());

        return new AppointmentResource($appointment->load(['patient', 'consultationType', ...$this->clinicalRelations($request)]));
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
     * Run a write that books a range of the agenda. Two users may validate the same free
     * range at the same time, so the day is locked and the range checked again before
     * writing; the unique index on the start and the `appointments_sin_solape` exclusion
     * constraint are the last line of defence.
     *
     * @template TResult
     *
     * @param  array{hora_inicio: string, hora_fin: string}|null  $range  Range to book, or null when it does not change.
     * @param  callable(): TResult  $write
     * @return TResult
     */
    private function saveSlot(AgendaService $agenda, string $fecha, ?array $range, ?Appointment $ignoring, callable $write): mixed
    {
        try {
            return DB::transaction(function () use ($agenda, $fecha, $range, $ignoring, $write) {
                if ($range !== null) {
                    DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ["agenda:{$fecha}"]);

                    $error = $agenda->appointmentRangeError(
                        CarbonImmutable::parse($fecha),
                        AgendaService::formatTime($range['hora_inicio']),
                        AgendaService::formatTime($range['hora_fin']),
                        $ignoring,
                    );

                    if ($error) {
                        throw ValidationException::withMessages([$error['campo'] => $error['mensaje']]);
                    }
                }

                return $write();
            });
        } catch (QueryException $exception) {
            // 23505: unique index on the start; 23P01: `appointments_sin_solape` (partial overlap).
            if (! $exception instanceof UniqueConstraintViolationException && $exception->getCode() !== '23P01') {
                throw $exception;
            }

            throw ValidationException::withMessages(['hora_inicio' => 'Ese horario acaba de ser ocupado por otra cita.']);
        }
    }
}
