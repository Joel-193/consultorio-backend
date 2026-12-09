<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\CheckCedulaRequest;
use App\Http\Requests\IndexPatientRequest;
use App\Http\Requests\StorePatientRequest;
use App\Http\Requests\UpdatePatientRequest;
use App\Http\Resources\AppointmentResource;
use App\Http\Resources\PatientResource;
use App\Models\AuditLog;
use App\Models\Patient;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PatientController extends Controller
{
    /**
     * List patients (RF07): general search, per-column filters and sorting on the whole table.
     */
    public function index(IndexPatientRequest $request): AnonymousResourceCollection
    {
        $patients = Patient::query()
            ->when($request->validated('search'), fn ($query, string $search) => $query->search($search))
            ->when($request->validated('numero_historia'), fn ($query, string $numero) => $query->whereLike('numero_historia', '%'.addcslashes($numero, '%_\\').'%'))
            ->when($request->validated('cedula'), fn ($query, string $cedula) => $query->whereLike('cedula', '%'.addcslashes($cedula, '%_\\').'%'))
            ->when($request->validated('estado_civil'), fn ($query, string $estadoCivil) => $query->where('estado_civil', $estadoCivil))
            ->when($request->sortColumn(), fn ($query, string $column) => $query->orderBy($column, $request->sortDirection()))
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->orderBy('id')
            ->paginate($request->validated('per_page', 15))
            ->withQueryString();

        return PatientResource::collection($patients);
    }

    /**
     * Register a new patient (RF05).
     */
    public function store(StorePatientRequest $request): PatientResource
    {
        return new PatientResource(Patient::createWithNumeroHistoria($request->validated()));
    }

    /**
     * Tell whether a cédula is free, held by an active patient or held by a
     * deleted one (with its id, so it can be restored). No personal data is sent.
     */
    public function checkCedula(CheckCedulaRequest $request): JsonResponse
    {
        $patient = Patient::withTrashed()->where('cedula', $request->validated('cedula'))->first(['id', 'deleted_at']);

        return response()->json([
            'data' => match (true) {
                $patient === null => ['estado' => 'disponible'],
                $patient->trashed() => ['estado' => 'eliminado', 'patient_id' => $patient->id],
                default => ['estado' => 'activo'],
            },
        ]);
    }

    /**
     * Display the patient's record (RF08). Only the physician can open a
     * deleted patient (to read its clinical record); for everyone else it does not exist.
     */
    public function show(Request $request, Patient $patient): PatientResource
    {
        if ($patient->trashed() && ! $request->user()->hasRole(UserRole::Medico)) {
            throw (new ModelNotFoundException)->setModel(Patient::class, [$patient->id]);
        }

        Gate::authorize('view', $patient);

        return new PatientResource($patient);
    }

    /**
     * Update the patient's basic data (RF06).
     */
    public function update(UpdatePatientRequest $request, Patient $patient): PatientResource
    {
        $patient->fill($request->validated());
        AuditLog::saveAudited($patient, $request);

        return new PatientResource($patient);
    }

    /**
     * Soft delete the patient; clinical records are kept. A patient with pending
     * appointments cannot be deleted until they are cancelled or rescheduled.
     */
    public function destroy(Request $request, Patient $patient): Response|JsonResponse
    {
        Gate::authorize('delete', $patient);

        $pendingAppointments = $patient->appointments()->pending()->orderBy('fecha')->orderBy('hora_inicio')->get();

        if ($pendingAppointments->isNotEmpty()) {
            return response()->json([
                'message' => 'El paciente tiene citas programadas pendientes. Cancélelas antes de eliminarlo.',
                'citas_pendientes' => AppointmentResource::collection($pendingAppointments),
            ], 409);
        }

        DB::transaction(function () use ($patient, $request): void {
            $patient->delete();
            AuditLog::record('eliminar', $patient, $request);
        });

        return response()->noContent();
    }

    /**
     * Restore a soft deleted patient, together with its clinical record number
     * and history. Its appointments are left as they are.
     */
    public function restore(Request $request, Patient $patient): PatientResource
    {
        Gate::authorize('restore', $patient);

        abort_unless($patient->trashed(), 409, 'El paciente no está eliminado.');

        DB::transaction(function () use ($patient, $request): void {
            $patient->restore();
            AuditLog::record('restaurar', $patient, $request);
        });

        return new PatientResource($patient);
    }
}
