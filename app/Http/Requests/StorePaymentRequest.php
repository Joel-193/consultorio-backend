<?php

namespace App\Http\Requests;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\Payment;
use App\Models\Service;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePaymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Payment::class);
    }

    /**
     * Trim the transfer data; a cash payment carries none.
     */
    protected function prepareForValidation(): void
    {
        if ($this->input('metodo_pago') === PaymentMethod::Efectivo->value) {
            $this->merge(['referencia' => null, 'banco' => null]);

            return;
        }

        foreach (['referencia', 'banco'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim($this->input($field)) ?: null]);
            }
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
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('activo', true)],
            'consultation_id' => ['nullable', 'integer', Rule::exists('consultations', 'id')->withoutTrashed()],
            'appointment_id' => ['nullable', 'integer', 'prohibits:consultation_id', Rule::exists('appointments', 'id')],
            'monto' => ['required', 'decimal:0,2', 'min:0.01', 'max:99999.99'],
            'metodo_pago' => ['required', Rule::enum(PaymentMethod::class)],
            'referencia' => ['nullable', 'required_if:metodo_pago,transferencia', 'string', 'max:50'],
            'banco' => ['nullable', 'string', 'max:60'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Get the "after" validation callables for the request: the linked
     * consultation or appointment must be the patient's, and the appointment attended.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->filled('appointment_id') || $validator->errors()->hasAny(['patient_id', 'appointment_id'])) {
                    return;
                }

                $appointment = Appointment::find($this->integer('appointment_id'));

                $error = match (true) {
                    $appointment->patient_id !== $this->integer('patient_id') => 'La cita no pertenece a este paciente.',
                    $appointment->estado !== AppointmentStatus::Atendida => 'Solo se pueden cobrar citas atendidas.',
                    default => null,
                };

                if ($error) {
                    $validator->errors()->add('appointment_id', $error);
                }
            },
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['service_id', 'monto'])) {
                    return;
                }

                $precio = Service::find($this->integer('service_id'))->precio;

                if (bccomp((string) $this->input('monto'), (string) $precio, 2) === 1) {
                    $validator->errors()->add(
                        'monto',
                        'El monto no puede superar el precio del servicio ('.number_format((float) $precio, 2, ',', '.').').',
                    );
                }
            },
            function (Validator $validator): void {
                if (! $this->filled('consultation_id') || $validator->errors()->hasAny(['patient_id', 'consultation_id'])) {
                    return;
                }

                if (Consultation::find($this->integer('consultation_id'))->patient_id !== $this->integer('patient_id')) {
                    $validator->errors()->add('consultation_id', 'La consulta no pertenece a este paciente.');
                }
            },
        ];
    }

    /**
     * Consultation the payment is linked to: the one sent (physician's id) or the one
     * registered for the attended appointment, which the secretary does not see.
     */
    public function consultationId(): ?int
    {
        if ($this->filled('appointment_id')) {
            return Appointment::find($this->integer('appointment_id'))->consultation()->value('id');
        }

        return $this->validated('consultation_id');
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
            'service_id.exists' => 'El servicio no existe o está inactivo.',
            'consultation_id.exists' => 'La consulta no existe.',
            'appointment_id.exists' => 'La cita no existe.',
            'appointment_id.prohibits' => 'Envíe la cita o la consulta, no ambas.',
            'monto.decimal' => 'El monto debe tener como máximo dos decimales.',
            'monto.min' => 'El monto debe ser mayor que cero.',
            'monto.max' => 'El monto no puede superar 99 999,99.',
            'referencia.required_if' => 'Ingrese el número de comprobante de la transferencia.',
        ];
    }
}
