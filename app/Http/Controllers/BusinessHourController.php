<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveBusinessHourRequest;
use App\Http\Resources\AffectedAppointmentResource;
use App\Http\Resources\BusinessHourResource;
use App\Models\BusinessHour;
use App\Services\AgendaService;
use App\Services\ScheduleNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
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
     * Replace the specified shift and return the scheduled appointments it leaves
     * outside the business hours. The other roles are notified when there are any.
     */
    public function update(SaveBusinessHourRequest $request, BusinessHour $businessHour, AgendaService $agenda, ScheduleNotifier $notifier): BusinessHourResource
    {
        $affected = $agenda->appointmentsLeftOutOfHours($businessHour, $request->validated());

        DB::transaction(function () use ($request, $businessHour, $affected, $notifier) {
            $before = $businessHour->replicate();
            $businessHour->update($request->validated());
            $notifier->shiftChanged($request->user(), $before, $request->validated(), $affected);
        });

        return (new BusinessHourResource($businessHour))->additional([
            'citas_afectadas' => AffectedAppointmentResource::collection($affected),
        ]);
    }

    /**
     * Remove the specified shift and return the scheduled appointments it leaves
     * outside the business hours.
     */
    public function destroy(Request $request, BusinessHour $businessHour, AgendaService $agenda, ScheduleNotifier $notifier): JsonResponse
    {
        Gate::authorize('delete', $businessHour);

        $affected = $agenda->appointmentsLeftOutOfHours($businessHour);

        DB::transaction(function () use ($request, $businessHour, $affected, $notifier) {
            $businessHour->delete();
            $notifier->shiftChanged($request->user(), $businessHour, null, $affected);
        });

        return response()->json([
            'citas_afectadas' => AffectedAppointmentResource::collection($affected),
        ]);
    }
}
