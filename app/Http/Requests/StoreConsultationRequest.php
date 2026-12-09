<?php

namespace App\Http\Requests;

use App\Enums\AppointmentStatus;
use App\Enums\PregnancyStatus;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\Pregnancy;
use App\Services\AgendaService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreConsultationRequest extends FormRequest
{
    /**
     * Ongoing pregnancy found while validating `control_prenatal`.
     */
    private ?Pregnancy $ongoingPregnancy = null;

    /**
     * Message shown when the appointment already has a consultation.
     */
    public const APPOINTMENT_TAKEN_MESSAGE = 'Esta cita ya tiene una consulta registrada.';

    /**
     * ICD-10 code with or without its decimal part (N76, N76.0, O09.51).
     */
    public const CIE10_PATTERN = '/^[A-Z][0-9][0-9A-Z](\.[0-9A-Z]{1,4})?$/';

    /**
     * Message shown for a malformed ICD-10 code.
     */
    public const CIE10_MESSAGE = 'El código CIE-10 no tiene un formato válido (p. ej. N76 o N76.0).';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Consultation::class);
    }

    /**
     * Normalize the ICD-10 code to upper case.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('cie10'))) {
            $this->merge(['cie10' => strtoupper(trim($this->input('cie10')))]);
        }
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
            'appointment_id' => ['nullable', 'integer', Rule::exists('appointments', 'id')],
            'fecha' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:today'],
            'motivo' => ['required', 'string', 'max:5000'],
            'examen_fisico' => ['nullable', 'string', 'max:5000'],
            'diagnostico' => ['required', 'string', 'max:5000'],
            'cie10' => ['nullable', 'string', 'regex:'.self::CIE10_PATTERN],
            'tratamiento' => ['nullable', 'string', 'max:5000'],
            'indicaciones' => ['nullable', 'string', 'max:5000'],
            'control_prenatal' => ['nullable', 'array'],
            ...collect(StorePrenatalControlRequest::measurementRules())
                ->mapWithKeys(fn (array $rules, string $field) => ["control_prenatal.{$field}" => str_replace('required_with:', 'required_with:control_prenatal.', $rules)])
                ->all(),
        ];
    }

    /**
     * Get the "after" validation callables for the request: the linked
     * appointment must be the patient's, not cancelled or missed, not in the
     * future, on the same date and without a consultation yet.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->filled('appointment_id') || $validator->errors()->hasAny(['patient_id', 'appointment_id', 'fecha'])) {
                    return;
                }

                $appointment = Appointment::find($this->integer('appointment_id'));

                $error = match (true) {
                    $appointment->patient_id !== $this->integer('patient_id') => ['appointment_id', 'La cita no pertenece a este paciente.'],
                    ! in_array($appointment->estado, [AppointmentStatus::Programada, AppointmentStatus::Atendida], true) => ['appointment_id', 'Solo se pueden vincular citas programadas o atendidas.'],
                    $appointment->fecha->isAfter(today()) => ['appointment_id', 'No se puede registrar la consulta de una cita futura.'],
                    $appointment->consultation()->withTrashed()->exists() => ['appointment_id', self::APPOINTMENT_TAKEN_MESSAGE],
                    $this->filled('fecha') && $this->input('fecha') !== $appointment->fecha->toDateString() => ['fecha', 'La fecha debe coincidir con la de la cita ('.AgendaService::formatDate($appointment->fecha).').'],
                    default => null,
                };

                if ($error) {
                    $validator->errors()->add(...$error);
                }
            },
            function (Validator $validator): void {
                if (! $this->has('control_prenatal') || $this->input('control_prenatal') === null || $validator->errors()->hasAny(['patient_id', 'appointment_id', 'fecha', 'control_prenatal'])) {
                    return;
                }

                if (! StorePrenatalControlRequest::hasAnyMeasurement((array) $this->input('control_prenatal'))) {
                    $validator->errors()->add('control_prenatal', StorePrenatalControlRequest::EMPTY_CONTROL_MESSAGE);

                    return;
                }

                $pregnancy = $this->ongoingPregnancy();

                if (! $pregnancy) {
                    $validator->errors()->add('control_prenatal', 'La paciente no tiene un embarazo en curso.');

                    return;
                }

                StorePrenatalControlRequest::validatePressure(
                    $validator,
                    $this->input('control_prenatal.presion_sistolica'),
                    $this->input('control_prenatal.presion_diastolica'),
                    'control_prenatal.',
                );
                StorePrenatalControlRequest::validateDateWithinPregnancy($validator, $pregnancy, $this->consultationDate(), 'control_prenatal');
            },
        ];
    }

    /**
     * Ongoing pregnancy of the patient, where the prenatal control is recorded.
     */
    public function ongoingPregnancy(): ?Pregnancy
    {
        // Memoized: the controller records the control in the pregnancy that was validated.
        return $this->ongoingPregnancy ??= Pregnancy::query()
            ->where('patient_id', $this->integer('patient_id'))
            ->where('estado', PregnancyStatus::EnCurso)
            ->first();
    }

    /**
     * Date of the consultation: the appointment's, the one sent or today.
     */
    public function consultationDate(): string
    {
        return ($this->filled('appointment_id') ? Appointment::find($this->integer('appointment_id'))?->fecha->toDateString() : null)
            ?? $this->input('fecha')
            ?? today()->toDateString();
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'patient_id.exists' => 'El paciente no existe o fue eliminado.',
            'appointment_id.exists' => 'La cita no existe.',
            'fecha.before_or_equal' => 'La fecha de la consulta no puede ser futura.',
            'cie10.regex' => self::CIE10_MESSAGE,
        ];
    }
}
