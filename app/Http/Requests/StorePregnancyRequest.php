<?php

namespace App\Http\Requests;

use App\Enums\PregnancyRisk;
use App\Enums\PregnancyStatus;
use App\Models\Pregnancy;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePregnancyRequest extends FormRequest
{
    /**
     * Message shown when the patient already has an ongoing pregnancy.
     */
    public const ONGOING_TAKEN_MESSAGE = 'La paciente ya tiene un embarazo en curso.';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Pregnancy::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'integer', Rule::exists('patients', 'id')->withoutTrashed()],
            ...self::clinicalRules(),
        ];
    }

    /**
     * Rules shared with the update request (where every field is optional).
     *
     * @return array<string, array<mixed>>
     */
    public static function clinicalRules(bool $partial = false): array
    {
        $required = $partial ? ['sometimes', 'required'] : ['required'];

        return [
            'fum' => [...$required, 'date_format:Y-m-d', 'before_or_equal:today'],
            'estado' => ['sometimes', 'required', Rule::enum(PregnancyStatus::class)],
            'riesgo' => ['sometimes', 'required', Rule::enum(PregnancyRisk::class)],
            'observaciones' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * Get the "after" validation callables for the request: only one ongoing
     * pregnancy per patient, and an ongoing one cannot be older than possible.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['patient_id', 'fum', 'estado'])) {
                    return;
                }

                $isOngoing = $this->enum('estado', PregnancyStatus::class, PregnancyStatus::EnCurso) === PregnancyStatus::EnCurso;

                if ($isOngoing && Pregnancy::where('patient_id', $this->integer('patient_id'))->where('estado', PregnancyStatus::EnCurso)->exists()) {
                    $validator->errors()->add('patient_id', self::ONGOING_TAKEN_MESSAGE);
                }

                if ($isOngoing && self::exceedsMaxWeeks($this->input('fum'))) {
                    $validator->errors()->add('fum', self::tooOldMessage());
                }
            },
        ];
    }

    /**
     * Whether a pregnancy with this FUM would already be past the longest plausible gestation.
     */
    public static function exceedsMaxWeeks(string $fum): bool
    {
        return CarbonImmutable::parse($fum)->addWeeks(Pregnancy::MAX_SEMANAS_GESTACION + 1)->lte(today());
    }

    /**
     * Message shown when an ongoing pregnancy would have an impossible gestational age.
     */
    public static function tooOldMessage(): string
    {
        return 'Con esa FUM el embarazo tendría más de '.Pregnancy::MAX_SEMANAS_GESTACION.' semanas. Regístrelo como finalizado.';
    }
}
