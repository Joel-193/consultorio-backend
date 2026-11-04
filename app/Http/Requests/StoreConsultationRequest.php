<?php

namespace App\Http\Requests;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Services\AgendaService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreConsultationRequest extends FormRequest
{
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
            'fecha' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'motivo' => ['required', 'string', 'max:5000'],
            'examen_fisico' => ['nullable', 'string', 'max:5000'],
            'diagnostico' => ['required', 'string', 'max:5000'],
            'cie10' => ['nullable', 'string', 'regex:'.self::CIE10_PATTERN],
            'tratamiento' => ['nullable', 'string', 'max:5000'],
            'indicaciones' => ['nullable', 'string', 'max:5000'],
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
        ];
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
