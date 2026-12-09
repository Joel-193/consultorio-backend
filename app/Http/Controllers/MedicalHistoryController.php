<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateMedicalHistoryRequest;
use App\Http\Resources\MedicalHistoryResource;
use App\Models\AuditLog;
use App\Models\MedicalHistory;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MedicalHistoryController extends Controller
{
    /**
     * Display the patient's gyneco-obstetric history (RF09). A patient without
     * a history yet gets an empty one. Deleted patients can still be read,
     * since their clinical records are kept; only active ones can be edited.
     */
    public function show(Request $request, Patient $patient): MedicalHistoryResource
    {
        $history = $this->historyOf($patient);

        Gate::authorize('view', $history);
        AuditLog::record('ver', $history, $request);

        return new MedicalHistoryResource($history);
    }

    /**
     * Create or update the patient's gyneco-obstetric history (RF09). Every
     * change is recorded in the audit log in the same transaction.
     */
    public function update(UpdateMedicalHistoryRequest $request, Patient $patient): MedicalHistoryResource
    {
        $history = $this->historyOf($patient);
        $history->fill($request->validated());

        AuditLog::saveAudited($history, $request);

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
