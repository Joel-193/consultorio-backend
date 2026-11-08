<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexScheduleBlockRequest;
use App\Http\Requests\SaveScheduleBlockRequest;
use App\Http\Resources\AffectedAppointmentResource;
use App\Http\Resources\ScheduleBlockResource;
use App\Models\ScheduleBlock;
use App\Services\AgendaService;
use App\Services\ScheduleNotifier;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Blocked periods of the agenda: holidays, vacations, congresses (RF27).
 */
class ScheduleBlockController extends Controller
{
    /**
     * List blocks that end today or later, or those touching ?from=&to= when given.
     */
    public function index(IndexScheduleBlockRequest $request): AnonymousResourceCollection
    {
        $blocks = ScheduleBlock::with('registradoPor')
            ->overlappingDates($request->from(), $request->to())
            ->orderBy('fecha_inicio')
            ->get();

        return ScheduleBlockResource::collection($blocks);
    }

    /**
     * Create a block even when it overlaps scheduled appointments, and return
     * those appointments so they can be rescheduled.
     */
    public function store(SaveScheduleBlockRequest $request, AgendaService $agenda, ScheduleNotifier $notifier): ScheduleBlockResource
    {
        return DB::transaction(function () use ($request, $agenda, $notifier) {
            $block = $request->user()->scheduleBlocksRegistered()->create($request->validated());

            return $this->withAffectedAppointments($request, $block, $agenda, $notifier, created: true);
        });
    }

    /**
     * Display the specified block.
     */
    public function show(ScheduleBlock $scheduleBlock): ScheduleBlockResource
    {
        Gate::authorize('view', $scheduleBlock);

        return new ScheduleBlockResource($scheduleBlock->load('registradoPor'));
    }

    /**
     * List the pending appointments inside a saved block, for whoever reschedules them.
     */
    public function affectedAppointments(ScheduleBlock $scheduleBlock, AgendaService $agenda): AnonymousResourceCollection
    {
        Gate::authorize('viewAffectedAppointments', $scheduleBlock);

        return AffectedAppointmentResource::collection($agenda->affectedAppointments($scheduleBlock));
    }

    /**
     * Replace the specified block and return the scheduled appointments it now covers.
     */
    public function update(SaveScheduleBlockRequest $request, ScheduleBlock $scheduleBlock, AgendaService $agenda, ScheduleNotifier $notifier): ScheduleBlockResource
    {
        return DB::transaction(function () use ($request, $scheduleBlock, $agenda, $notifier) {
            $scheduleBlock->update([
                'hora_inicio' => null,
                'hora_fin' => null,
                ...$request->validated(),
            ]);

            return $this->withAffectedAppointments($request, $scheduleBlock, $agenda, $notifier, created: false);
        });
    }

    /**
     * Remove the specified block, reopening its days.
     */
    public function destroy(ScheduleBlock $scheduleBlock): Response
    {
        Gate::authorize('delete', $scheduleBlock);

        $scheduleBlock->delete();

        return response()->noContent();
    }

    /**
     * Return the block with the scheduled appointments it covers, and notify the other roles when there are any.
     */
    private function withAffectedAppointments(Request $request, ScheduleBlock $block, AgendaService $agenda, ScheduleNotifier $notifier, bool $created): ScheduleBlockResource
    {
        $affected = $agenda->affectedAppointments($block);
        $notifier->blockSaved($request->user(), $block, $created, $affected);

        return (new ScheduleBlockResource($block->load('registradoPor')))->additional([
            'citas_afectadas' => AffectedAppointmentResource::collection($affected),
        ]);
    }
}
