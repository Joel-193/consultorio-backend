<?php

namespace App\Http\Requests;

use App\Enums\PregnancyClosureReason;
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
     * pregnancy must be the patient's only ongoing one, have consistent closure
     * data, not overlap with her other pregnancies, and its FUM cannot be later
     * than any of its controls. Reopening (estado en_curso) clears the closure.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['fum', 'estado', 'motivo_cierre', 'fecha_cierre'])) {
                    return;
                }

                /** @var Pregnancy $pregnancy */
                $pregnancy = $this->route('pregnancy');
                $fum = $this->input('fum', $pregnancy->fum->toDateString());
                $estado = $this->enum('estado', PregnancyStatus::class, $pregnancy->estado);
                $keepsClosure = $estado === PregnancyStatus::Finalizado && $pregnancy->estado === PregnancyStatus::Finalizado;

                StorePregnancyRequest::validatePregnancy($validator, $pregnancy->patient_id, [
                    'fum' => $fum,
                    'estado' => $estado,
                    'motivo_cierre' => $this->has('motivo_cierre') || ! $keepsClosure
                        ? $this->enum('motivo_cierre', PregnancyClosureReason::class)
                        : $pregnancy->motivo_cierre,
                    'fecha_cierre' => $this->has('fecha_cierre') || ! $keepsClosure
                        ? $this->input('fecha_cierre')
                        : $pregnancy->fecha_cierre?->toDateString(),
                    'observaciones_cierre' => $this->has('observaciones_cierre') || ! $keepsClosure
                        ? $this->input('observaciones_cierre')
                        : $pregnancy->observaciones_cierre,
                ], ongoingKey: 'estado', current: $pregnancy, closing: $estado === PregnancyStatus::Finalizado && ! $keepsClosure);

                if ($pregnancy->prenatalControls()->whereDate('fecha', '<', $fum)->exists()) {
                    $validator->errors()->add('fum', 'La FUM no puede ser posterior a la fecha de un control prenatal ya registrado.');
                }
            },
        ];
    }

    /**
     * Fields to save: reopening a pregnancy clears its closure.
     *
     * @return array<string, mixed>
     */
    public function pregnancyData(): array
    {
        return $this->enum('estado', PregnancyStatus::class) === PregnancyStatus::EnCurso
            ? [...$this->validated(), 'motivo_cierre' => null, 'fecha_cierre' => null, 'observaciones_cierre' => null]
            : $this->validated();
    }
}
