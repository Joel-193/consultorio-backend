<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Models\Consultation;
use App\Models\Payment;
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
            'monto' => ['required', 'decimal:0,2', 'min:0.01', 'max:99999.99'],
            'metodo_pago' => ['required', Rule::enum(PaymentMethod::class)],
            'referencia' => ['nullable', 'required_if:metodo_pago,transferencia', 'string', 'max:50'],
            'banco' => ['nullable', 'string', 'max:60'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Get the "after" validation callables for the request: the linked
     * consultation must be the patient's.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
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
            'monto.decimal' => 'El monto debe tener como máximo dos decimales.',
            'monto.min' => 'El monto debe ser mayor que cero.',
            'monto.max' => 'El monto no puede superar 99 999,99.',
            'referencia.required_if' => 'Ingrese el número de comprobante de la transferencia.',
        ];
    }
}
