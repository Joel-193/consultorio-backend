<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveConsultationTypeRequest;
use App\Http\Resources\ConsultationTypeResource;
use App\Models\ConsultationType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Catalog of consultation types. Small and rarely edited, so it is listed without pagination.
 */
class ConsultationTypeController extends Controller
{
    /**
     * List every type ordered by name; ?activo=1 returns only the ones that can be chosen.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', ConsultationType::class);

        $request->validate(['activo' => ['nullable', 'boolean']]);

        return ConsultationTypeResource::collection(
            ConsultationType::when($request->boolean('activo'), fn ($query) => $query->active())->orderBy('nombre')->get()
        );
    }

    /**
     * Add a type.
     */
    public function store(SaveConsultationTypeRequest $request): ConsultationTypeResource
    {
        return new ConsultationTypeResource(ConsultationType::create($request->validated()));
    }

    /**
     * Display the specified type.
     */
    public function show(ConsultationType $consultationType): ConsultationTypeResource
    {
        Gate::authorize('view', $consultationType);

        return new ConsultationTypeResource($consultationType);
    }

    /**
     * Edit, deactivate or reactivate the specified type. Appointments keep their type.
     */
    public function update(SaveConsultationTypeRequest $request, ConsultationType $consultationType): ConsultationTypeResource
    {
        $consultationType->update($request->validated());

        return new ConsultationTypeResource($consultationType);
    }
}
