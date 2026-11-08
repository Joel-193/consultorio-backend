<?php

namespace App\Http\Requests;

use App\Enums\AppointmentStatus;
use App\Services\AgendaService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Reschedules a scheduled appointment or changes its type or notes (RF15).
 */
class UpdateAppointmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('appointment'));
    }

    /**
     * Get the validation rules that apply to the request. Its current type is accepted
     * even if it was deactivated afterwards.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $currentType = $this->route('appointment')->consultation_type_id;

        return [
            'consultation_type_id' => ['sometimes', 'nullable', 'integer', Rule::exists('consultation_types', 'id')
                ->where(fn (Builder $query) => $query->where('activo', true)->orWhere('id', $currentType))],
            'fecha' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'hora_inicio' => ['sometimes', 'required', 'required_with:hora_fin', 'date_format:H:i'],
            'hora_fin' => ['sometimes', 'required', 'required_with:hora_inicio', 'date_format:H:i', 'after:hora_inicio'],
            'motivo' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'observaciones' => ['sometimes', 'nullable', 'string', 'max:1000'],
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
            'hora_inicio.required_with' => 'Indique la hora de inicio junto con la hora de fin.',
            'hora_fin.required_with' => 'Indique la hora de fin junto con la hora de inicio.',
            'hora_fin.after' => 'La hora de fin debe ser posterior a la hora de inicio.',
        ];
    }

    /**
     * The appointment's own range does not count as taken, so it can be moved or lengthened.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(AgendaService $agenda): array
    {
        return [
            function (Validator $validator) use ($agenda): void {
                $appointment = $this->route('appointment');

                if ($appointment->estado !== AppointmentStatus::Programada) {
                    $validator->errors()->add('estado', 'Solo se pueden modificar citas programadas.');

                    return;
                }

                if ($validator->errors()->hasAny(['fecha', 'hora_inicio', 'hora_fin']) || ! $this->hasAny(['fecha', 'hora_inicio', 'hora_fin'])) {
                    return;
                }

                $error = $agenda->appointmentRangeError(
                    CarbonImmutable::parse($this->input('fecha', $appointment->fecha->toDateString())),
                    $this->input('hora_inicio', AgendaService::formatTime($appointment->hora_inicio)),
                    $this->input('hora_fin', AgendaService::formatTime($appointment->hora_fin)),
                    ignoring: $appointment,
                );

                if ($error) {
                    $validator->errors()->add($error['campo'], $error['mensaje']);
                }
            },
        ];
    }
}
