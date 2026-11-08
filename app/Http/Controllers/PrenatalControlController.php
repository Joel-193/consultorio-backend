<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePrenatalControlRequest;
use App\Http\Requests\UpdatePrenatalControlRequest;
use App\Http\Resources\PrenatalControlResource;
use App\Models\AuditLog;
use App\Models\Pregnancy;
use App\Models\PrenatalControl;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Prenatal controls of a pregnancy. The gestational age is calculated from the
 * FUM. They are never deleted: corrections are kept in the audit log.
 */
class PrenatalControlController extends Controller
{
    /**
     * List the controls of a pregnancy in chronological order.
     */
    public function index(Pregnancy $pregnancy): AnonymousResourceCollection
    {
        Gate::authorize('view', $pregnancy);

        return PrenatalControlResource::collection($pregnancy->prenatalControls()->orderBy('fecha')->orderBy('id')->get());
    }

    /**
     * Register a control, optionally linked to the consultation where it was taken.
     */
    public function store(StorePrenatalControlRequest $request, Pregnancy $pregnancy): PrenatalControlResource
    {
        try {
            $control = $pregnancy->prenatalControls()->create([
                ...$request->validated(),
                'fecha' => $request->controlDate(),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['consultation_id' => StorePrenatalControlRequest::CONSULTATION_TAKEN_MESSAGE]);
        }

        return new PrenatalControlResource($control);
    }

    /**
     * Display the specified control.
     */
    public function show(Pregnancy $pregnancy, PrenatalControl $prenatalControl): PrenatalControlResource
    {
        Gate::authorize('view', $pregnancy);

        return new PrenatalControlResource($prenatalControl);
    }

    /**
     * Correct a control, recording the change in the audit log.
     */
    public function update(UpdatePrenatalControlRequest $request, Pregnancy $pregnancy, PrenatalControl $prenatalControl): PrenatalControlResource
    {
        $prenatalControl->fill($request->validated());

        AuditLog::saveAudited($prenatalControl, $request);

        return new PrenatalControlResource($prenatalControl);
    }
}
