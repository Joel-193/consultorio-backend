<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateMedicalHistoryRequest;
use App\Http\Resources\MedicalHistoryResource;
use App\Models\MedicalHistory;
use App\Models\Patient;
use Illuminate\Support\Facades\Gate;

class MedicalHistoryController extends Controller
{
    /**
     * Display the patient's gyneco-obstetric history (RF09). A patient without
     * a history yet gets an empty one.
     */
    public function show(Patient $patient): MedicalHistoryResource
    {
        $history = $this->historyOf($patient);

        Gate::authorize('view', $history);

        return new MedicalHistoryResource($history);
    }

    /**
     * Create or update the patient's gyneco-obstetric history (RF09).
     */
    public function update(UpdateMedicalHistoryRequest $request, Patient $patient): MedicalHistoryResource
    {
        $history = $this->historyOf($patient);
        $history->fill($request->validated())->save();

        return new MedicalHistoryResource($history);
    }

    /**
     * Get the patient's history, or a new unsaved one.
     */
    private function historyOf(Patient $patient): MedicalHistory
    {
        return $patient->medicalHistory ?? $patient->medicalHistory()->make();
    }
}
