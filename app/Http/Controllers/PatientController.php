<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexPatientRequest;
use App\Http\Requests\StorePatientRequest;
use App\Http\Requests\UpdatePatientRequest;
use App\Http\Resources\PatientResource;
use App\Models\Patient;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class PatientController extends Controller
{
    /**
     * List patients, optionally filtered by name, cédula or clinical record number (RF07).
     */
    public function index(IndexPatientRequest $request): AnonymousResourceCollection
    {
        $patients = Patient::query()
            ->when($request->validated('search'), fn ($query, string $search) => $query->search($search))
            ->orderBy('apellidos')
            ->orderBy('nombres')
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
     * Soft delete the patient; clinical records are kept.
     */
    public function destroy(Patient $patient): Response
    {
        Gate::authorize('delete', $patient);

        $patient->delete();

        return response()->noContent();
    }
}
