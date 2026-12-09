<?php

namespace App\Http\Controllers;

use App\Enums\PregnancyStatus;
use App\Http\Requests\ClosePregnancyRequest;
use App\Http\Requests\IndexPregnancyRequest;
use App\Http\Requests\StorePregnancyRequest;
use App\Http\Requests\UpdatePregnancyRequest;
use App\Http\Resources\PregnancyResource;
use App\Models\AuditLog;
use App\Models\Pregnancy;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Pregnancies of the patients. They are never deleted: mistakes are corrected
 * and every correction is kept in the audit log.
 */
class PregnancyController extends Controller
{
    /**
     * List pregnancies, ongoing ones first and then by most recent FUM.
     */
    public function index(IndexPregnancyRequest $request): AnonymousResourceCollection
    {
        $pregnancies = Pregnancy::query()
            ->with('patient')
            ->withCount('prenatalControls')
            ->when($request->validated('patient_id'), fn ($query, int $patientId) => $query->where('patient_id', $patientId))
            ->when($request->validated('estado'), fn ($query, string $estado) => $query->where('estado', $estado))
            ->when($request->validated('riesgo'), fn ($query, string $riesgo) => $query->where('riesgo', $riesgo))
            ->orderByRaw('estado = ? desc', [PregnancyStatus::EnCurso->value])
            ->orderByDesc('fum')
            ->orderByDesc('id')
            ->paginate($request->validated('per_page', 15))
            ->withQueryString();

        return PregnancyResource::collection($pregnancies);
    }

    /**
     * Register a pregnancy; its FPP is calculated from the FUM.
     */
    public function store(StorePregnancyRequest $request): PregnancyResource
    {
        try {
            $pregnancy = Pregnancy::create($request->validated());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['patient_id' => StorePregnancyRequest::ONGOING_TAKEN_MESSAGE]);
        }

        return new PregnancyResource($pregnancy->load('patient')->loadCount('prenatalControls'));
    }

    /**
     * Display a pregnancy with its prenatal controls in chronological order.
     */
    public function show(Request $request, Pregnancy $pregnancy): PregnancyResource
    {
        Gate::authorize('view', $pregnancy);
        AuditLog::record('ver', $pregnancy, $request);

        return new PregnancyResource($this->loadDetail($pregnancy));
    }

    /**
     * Correct a pregnancy, recording the change in the audit log. A new FUM
     * recalculates the FPP and the gestational age of every control.
     */
    public function update(UpdatePregnancyRequest $request, Pregnancy $pregnancy): PregnancyResource
    {
        $pregnancy->fill($request->pregnancyData());

        try {
            DB::transaction(function () use ($pregnancy, $request): void {
                AuditLog::saveAudited($pregnancy, $request);

                if ($pregnancy->wasChanged('fum')) {
                    $pregnancy->recalculateControlWeeks();
                }
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['estado' => StorePregnancyRequest::ONGOING_TAKEN_MESSAGE]);
        }

        return new PregnancyResource($this->loadDetail($pregnancy));
    }

    /**
     * Close an ongoing pregnancy with its reason and date, recording it in the audit log.
     */
    public function close(ClosePregnancyRequest $request, Pregnancy $pregnancy): PregnancyResource
    {
        $pregnancy->fill([...$request->validated(), 'estado' => PregnancyStatus::Finalizado]);

        AuditLog::saveAudited($pregnancy, $request);

        return new PregnancyResource($this->loadDetail($pregnancy));
    }

    /**
     * Load the patient and the prenatal controls shown in the detail.
     */
    private function loadDetail(Pregnancy $pregnancy): Pregnancy
    {
        return $pregnancy->load(['patient', 'prenatalControls' => fn ($query) => $query->orderBy('fecha')->orderBy('id')])
            ->loadCount('prenatalControls');
    }
}
