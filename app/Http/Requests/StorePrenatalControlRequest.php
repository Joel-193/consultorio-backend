<?php

namespace App\Http\Requests;

use App\Enums\PregnancyStatus;
use App\Models\Consultation;
use App\Models\Pregnancy;
use App\Models\PrenatalControl;
use App\Services\AgendaService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePrenatalControlRequest extends FormRequest
{
    /**
     * Message shown when a control is sent without any measurement or observation.
     */
    public const EMPTY_CONTROL_MESSAGE = 'Ingrese al menos un dato del control prenatal.';

    /**
     * Message shown when a control is sent to a closed pregnancy.
     */
    public const CLOSED_PREGNANCY_MESSAGE = 'El embarazo está cerrado: no admite nuevos controles. Si se cerró por error, reábralo primero.';

    /**
     * Message shown when the consultation already has a prenatal control.
     */
    public const CONSULTATION_TAKEN_MESSAGE = 'Esta consulta ya tiene un control prenatal registrado.';

    /**
     * Message shown when the patient of the pregnancy has been deleted.
     */
    public const DELETED_PATIENT_MESSAGE = 'La paciente está eliminada: no se pueden registrar controles. Restaúrela primero.';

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
        return [
            'consultation_id' => ['nullable', 'integer', Rule::exists('consultations', 'id')->withoutTrashed()],
            'fecha' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:today'],
            ...self::measurementRules(),
        ];
    }

    /**
     * Ranges of the measurements, shared with the update request.
     *
     * @return array<string, array<mixed>>
     */
    public static function measurementRules(): array
    {
        return [
            'peso' => ['nullable', 'numeric', 'between:20,300'],
            'presion_sistolica' => ['nullable', 'integer', 'between:50,250', 'required_with:presion_diastolica'],
            'presion_diastolica' => ['nullable', 'integer', 'between:30,150', 'required_with:presion_sistolica'],
            'altura_uterina' => ['nullable', 'numeric', 'between:0,50'],
            'fcf' => ['nullable', 'integer', 'between:60,220'],
            'movimientos_fetales' => ['nullable', 'boolean'],
            'edema' => ['nullable', 'boolean'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * Get the "after" validation callables for the request: the consultation
     * must be the patient's, on the same date and without a control yet, and
     * the date must fall within the pregnancy.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Pregnancy $pregnancy */
                $pregnancy = $this->route('pregnancy');

                if ($pregnancy->estado !== PregnancyStatus::EnCurso) {
                    $validator->errors()->add('control', self::CLOSED_PREGNANCY_MESSAGE);

                    return;
                }

                if ($pregnancy->patient()->withTrashed()->value('deleted_at') !== null) {
                    $validator->errors()->add('control', self::DELETED_PATIENT_MESSAGE);

                    return;
                }

                if (! self::hasAnyMeasurement($this->all())) {
                    $validator->errors()->add('control', self::EMPTY_CONTROL_MESSAGE);
                }

                if ($this->filled('consultation_id') && ! $validator->errors()->hasAny(['consultation_id', 'fecha'])) {
                    $consultation = Consultation::find($this->integer('consultation_id'));

                    $error = match (true) {
                        $consultation->patient_id !== $pregnancy->patient_id => ['consultation_id', 'La consulta no pertenece a esta paciente.'],
                        PrenatalControl::withTrashed()->where('consultation_id', $consultation->id)->exists() => ['consultation_id', self::CONSULTATION_TAKEN_MESSAGE],
                        $this->filled('fecha') && $this->input('fecha') !== $consultation->fecha->toDateString() => ['fecha', 'La fecha debe coincidir con la de la consulta ('.AgendaService::formatDate($consultation->fecha).').'],
                        default => null,
                    };

                    if ($error) {
                        $validator->errors()->add(...$error);
                    }
                }

                self::validatePressure($validator, $this->input('presion_sistolica'), $this->input('presion_diastolica'));

                if (! $validator->errors()->hasAny(['consultation_id', 'fecha'])) {
                    self::validateDateWithinPregnancy($validator, $pregnancy, $this->controlDate());
                }
            },
        ];
    }

    /**
     * Date of the control: the one sent, the consultation's or today.
     */
    public function controlDate(): string
    {
        return $this->input('fecha')
            ?? ($this->filled('consultation_id') ? Consultation::find($this->integer('consultation_id'))?->fecha->toDateString() : null)
            ?? today()->toDateString();
    }

    /**
     * Whether at least one measurement or observation was sent (an empty control is useless).
     *
     * @param  array<string, mixed>  $control
     */
    public static function hasAnyMeasurement(array $control): bool
    {
        return collect(array_keys(self::measurementRules()))
            ->contains(fn (string $field) => isset($control[$field]) && $control[$field] !== '');
    }

    /**
     * The diastolic pressure must be lower than the systolic one.
     */
    public static function validatePressure(Validator $validator, mixed $systolic, mixed $diastolic, string $prefix = ''): void
    {
        if (is_numeric($systolic) && is_numeric($diastolic) && ! $validator->errors()->hasAny([$prefix.'presion_sistolica', $prefix.'presion_diastolica']) && (int) $diastolic >= (int) $systolic) {
            $validator->errors()->add($prefix.'presion_diastolica', 'La presión diastólica debe ser menor que la sistólica.');
        }
    }

    /**
     * The control must be on or after the FUM and within the longest plausible gestation.
     */
    public static function validateDateWithinPregnancy(Validator $validator, Pregnancy $pregnancy, string $date, string $key = 'fecha'): void
    {
        $fecha = CarbonImmutable::parse($date);

        if ($fecha->lt($pregnancy->fum)) {
            $validator->errors()->add($key, 'La fecha del control no puede ser anterior a la FUM ('.AgendaService::formatDate($pregnancy->fum).').');
        } elseif ($pregnancy->weeksOn($fecha) > Pregnancy::MAX_SEMANAS_GESTACION) {
            $validator->errors()->add($key, 'En esa fecha el embarazo tendría más de '.Pregnancy::MAX_SEMANAS_GESTACION.' semanas.');
        }
    }
}
