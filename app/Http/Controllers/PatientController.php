<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexPatientRequest;
use App\Http\Requests\StorePatientRequest;
use App\Http\Requests\UpdatePatientRequest;
use App\Http\Resources\AppointmentResource;
use App\Http\Resources\PatientResource;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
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
        return new PatientResource(Patient::create($request->validated()));
    }

    /**
     * Display the patient's record (RF08).
     */
    public function show(Patient $patient): PatientResource
    {
        Gate::authorize('view', $patient);

        return new PatientResource($patient);
    }

    /**
     * Update the patient's basic data (RF06).
     */
    public function update(UpdatePatientRequest $request, Patient $patient): PatientResource
    {
        $patient->update($request->validated());

        return new PatientResource($patient);
    }

    /**
     * Soft delete the patient; clinical records are kept. A patient with pending
     * appointments cannot be deleted until they are cancelled or rescheduled.
     */
    public function destroy(Patient $patient): Response|JsonResponse
    {
        Gate::authorize('delete', $patient);

        $pendingAppointments = $patient->appointments()->pending()->orderBy('fecha')->orderBy('hora')->get();

        if ($pendingAppointments->isNotEmpty()) {
            return response()->json([
                'message' => 'El paciente tiene citas programadas pendientes. Cancélelas antes de eliminarlo.',
                'citas_pendientes' => AppointmentResource::collection($pendingAppointments),
            ], 409);
        }

        $patient->delete();

        return response()->noContent();
    }

    /**
     * Restore a soft deleted patient, together with its clinical record number
     * and history. Its appointments are left as they are.
     */
    public function restore(Patient $patient): PatientResource
    {
        Gate::authorize('restore', $patient);

        abort_unless($patient->trashed(), 409, 'El paciente no está eliminado.');

        $patient->restore();

        return new PatientResource($patient);
    }
}
