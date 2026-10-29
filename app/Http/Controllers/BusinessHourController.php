<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveBusinessHourRequest;
use App\Http\Resources\BusinessHourResource;
use App\Models\BusinessHour;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Business hours of the clinic (RF26).
 */
class BusinessHourController extends Controller
{
    /**
     * List every shift ordered by weekday and start time.
     */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', BusinessHour::class);

        return BusinessHourResource::collection(BusinessHour::orderBy('dia_semana')->orderBy('hora_inicio')->get());
    }

    /**
     * Add a shift.
     */
    public function store(SaveBusinessHourRequest $request): BusinessHourResource
    {
        return new BusinessHourResource(BusinessHour::create($request->validated()));
    }

    /**
     * Display the specified shift.
     */
    public function show(BusinessHour $businessHour): BusinessHourResource
    {
        Gate::authorize('view', $businessHour);

        return new BusinessHourResource($businessHour);
    }

    /**
     * Replace the specified shift.
     */
    public function update(SaveBusinessHourRequest $request, BusinessHour $businessHour): BusinessHourResource
    {
        $businessHour->update($request->validated());

        return new BusinessHourResource($businessHour);
    }

    /**
     * Remove the specified shift.
     */
    public function destroy(BusinessHour $businessHour): Response
    {
        Gate::authorize('delete', $businessHour);

        $businessHour->delete();

        return response()->noContent();
    }
}
