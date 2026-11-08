<?php

namespace App\Http\Requests;

use App\Enums\PregnancyStatus;
use App\Models\Pregnancy;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Corrections of a pregnancy: FUM (the FPP and the weeks of its controls are
 * recalculated), status, risk and notes. The patient cannot be changed.
 */
class UpdatePregnancyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('pregnancy'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return StorePregnancyRequest::clinicalRules(partial: true);
    }

    /**
     * Get the "after" validation callables for the request: the resulting
     * pregnancy must be the patient's only ongoing one, not older than possible,
     * and its FUM cannot be later than any of its controls.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['fum', 'estado'])) {
                    return;
                }

                /** @var Pregnancy $pregnancy */
                $pregnancy = $this->route('pregnancy');
                $fum = $this->input('fum', $pregnancy->fum->toDateString());
                $isOngoing = $this->enum('estado', PregnancyStatus::class, $pregnancy->estado) === PregnancyStatus::EnCurso;

                $otherOngoing = Pregnancy::where('patient_id', $pregnancy->patient_id)
                    ->whereKeyNot($pregnancy->id)
                    ->where('estado', PregnancyStatus::EnCurso)
                    ->exists();

                if ($isOngoing && $otherOngoing) {
                    $validator->errors()->add('estado', StorePregnancyRequest::ONGOING_TAKEN_MESSAGE);
                }

                if ($isOngoing && StorePregnancyRequest::exceedsMaxWeeks($fum)) {
                    $validator->errors()->add('fum', StorePregnancyRequest::tooOldMessage());
                }

                if ($pregnancy->prenatalControls()->whereDate('fecha', '<', $fum)->exists()) {
                    $validator->errors()->add('fum', 'La FUM no puede ser posterior a la fecha de un control prenatal ya registrado.');
                }
            },
        ];
    }
}
