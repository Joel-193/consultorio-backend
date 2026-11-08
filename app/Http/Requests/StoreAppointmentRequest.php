<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use App\Services\AgendaService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAppointmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Appointment::class);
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
            'consultation_type_id' => ['nullable', 'integer', Rule::exists('consultation_types', 'id')->where('activo', true)],
            'fecha' => ['required', 'date_format:Y-m-d'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'motivo' => ['nullable', 'string', 'max:1000'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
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
            'consultation_type_id.exists' => 'El tipo de consulta no existe o está desactivado.',
            'hora_fin.after' => 'La hora de fin debe ser posterior a la hora de inicio.',
        ];
    }

    /**
     * Reject ranges off the 15 minute grid, outside business hours, on blocked days, in the
     * past or crossing another appointment.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(AgendaService $agenda): array
    {
        return [
            function (Validator $validator) use ($agenda): void {
                if ($validator->errors()->hasAny(['fecha', 'hora_inicio', 'hora_fin'])) {
                    return;
                }

                $error = $agenda->appointmentRangeError(CarbonImmutable::parse($this->input('fecha')), $this->input('hora_inicio'), $this->input('hora_fin'));

                if ($error) {
                    $validator->errors()->add($error['campo'], $error['mensaje']);
                }
            },
        ];
    }
}
