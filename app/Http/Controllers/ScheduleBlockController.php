<?php

namespace App\Http\Controllers;

use App\Enums\ScheduleBlockStatus;
use App\Enums\ScheduleBlockType;
use App\Enums\UserRole;
use App\Http\Requests\IndexScheduleBlockRequest;
use App\Http\Requests\PreviewScheduleBlockRequest;
use App\Http\Requests\SaveScheduleBlockRequest;
use App\Http\Resources\AffectedAppointmentResource;
use App\Http\Resources\ScheduleBlockResource;
use App\Models\ScheduleBlock;
use App\Services\AgendaService;
use App\Services\ScheduleNotifier;
use Illuminate\Http\JsonResponse;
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
     * List blocks page by page, with the range and filters of IndexScheduleBlockRequest:
     * type, status ("vigente" = upcoming or in progress), reason, and only the user's own
     * (`mias`). With `periodo=auto` the response says which of `periodos` was used. Upcoming
     * first; past blocks (history) most recent first. The physician and the
     * secretary also get how many pending appointments each one leaves to reschedule.
     */
    public function index(IndexScheduleBlockRequest $request, AgendaService $agenda): AnonymousResourceCollection
    {
        $status = $request->status();
        $filtered = fn (?string $periodo) => ScheduleBlock::with('registradoPor')
            ->overlappingDates(...$request->range($periodo))
            ->when($request->type(), fn ($query, ScheduleBlockType $type) => $query->where('tipo', $type))
            ->when($status === 'vigente', fn ($query) => $query->whereNot(fn ($query) => $query->withStatus(ScheduleBlockStatus::Pasado)))
            ->when($status instanceof ScheduleBlockStatus, fn ($query) => $query->withStatus($status))
            ->when($request->boolean('mias'), fn ($query) => $query->where('registrado_por', $request->user()->getKey()))
            ->when($request->validated('search'), fn ($query, string $search) => $query->whereLike('motivo', '%'.addcslashes($search, '%_\\').'%'));

        // periodo=auto: the first period (in the given order) that has any block, or the first one.
        $candidates = $request->autoPeriods();
        $periodo = $candidates === []
            ? null
            : collect($candidates)->first(fn (string $candidate) => $filtered($candidate)->exists(), $candidates[0]);

        $today = today()->toDateString();
        $blocks = $filtered($periodo)
            // "todos": current and upcoming first (soonest first), then the history (most recent first).
            ->when($status === 'todos', fn ($query) => $query
                ->orderByRaw('CASE WHEN fecha_fin < ? THEN 1 ELSE 0 END', [$today])
                ->orderByRaw('CASE WHEN fecha_fin >= ? THEN fecha_inicio END ASC', [$today])
                ->orderByDesc('fecha_inicio'))
            ->orderBy('fecha_inicio', $status === ScheduleBlockStatus::Pasado ? 'desc' : 'asc')
            ->orderBy('hora_inicio')
            ->orderBy('id')
            ->paginate($request->validated('per_page', 20))
            ->withQueryString();

        if ($request->user()->hasRole(UserRole::Medico, UserRole::Secretaria)) {
            $counts = $agenda->affectedCounts($blocks->getCollection());
            $blocks->getCollection()->each(fn (ScheduleBlock $block) => $block->citas_por_reprogramar = $counts[$block->getKey()]);
        }

        return ScheduleBlockResource::collection($blocks)->additional($periodo === null ? [] : ['periodo' => $periodo]);
    }

    /**
     * Create a block even when it overlaps scheduled appointments, and return
     * those appointments so they can be rescheduled.
     */
    public function store(SaveScheduleBlockRequest $request, AgendaService $agenda, ScheduleNotifier $notifier): ScheduleBlockResource
    {
        return DB::transaction(function () use ($request, $agenda, $notifier) {
            $block = $request->user()->scheduleBlocksRegistered()->create([...$request->validated(), 'tipo' => $request->blockType()]);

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
     * Count the pending appointments a block would cover, before saving it, so the user can
     * decide whether to continue. Only the count: the administrator has no access to appointments.
     */
    public function preview(PreviewScheduleBlockRequest $request, AgendaService $agenda): JsonResponse
    {
        return response()->json(['citas_afectadas' => $agenda->appointmentsInsideBlock($request->block())->count()]);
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
    public function update(SaveScheduleBlockRequest $request, ScheduleBlock $scheduleBlock, AgendaService $agenda, ScheduleNotifier $notifier): ScheduleBlockResource|JsonResponse
    {
        if ($scheduleBlock->status() === ScheduleBlockStatus::Pasado) {
            return $this->historyResponse();
        }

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
     * Remove an upcoming block, reopening its days. A block in progress can only be shortened
     * and a past one is kept as history (409).
     */
    public function destroy(ScheduleBlock $scheduleBlock): Response|JsonResponse
    {
        Gate::authorize('delete', $scheduleBlock);

        return match ($scheduleBlock->status()) {
            ScheduleBlockStatus::Pasado => $this->historyResponse(),
            ScheduleBlockStatus::EnCurso => response()->json([
                'message' => 'Este bloqueo ya empezó y no se puede eliminar. Use «Terminar ahora» para acortarlo.',
            ], 409),
            ScheduleBlockStatus::Proximo => tap(response()->noContent(), fn () => $scheduleBlock->delete()),
        };
    }

    /**
     * "Terminar ahora": shorten a block in progress so it ends at this moment and frees the
     * rest of the agenda. When the physician ends an absence early, the secretary is notified.
     */
    public function endNow(Request $request, ScheduleBlock $scheduleBlock, ScheduleNotifier $notifier): ScheduleBlockResource|JsonResponse
    {
        Gate::authorize('update', $scheduleBlock);

        if ($scheduleBlock->status() !== ScheduleBlockStatus::EnCurso) {
            return response()->json(['message' => 'Solo se puede terminar ahora un bloqueo en curso.'], 409);
        }

        DB::transaction(function () use ($request, $scheduleBlock, $notifier) {
            $scheduleBlock->endNow();
            $notifier->absenceEndedEarly($request->user(), $scheduleBlock);
        });

        return new ScheduleBlockResource($scheduleBlock->load('registradoPor'));
    }

    private function historyResponse(): JsonResponse
    {
        return response()->json(['message' => 'Este bloqueo ya terminó y se conserva como historial.'], 409);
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
