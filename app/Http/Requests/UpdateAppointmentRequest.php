<?php

namespace App\Http\Requests;

use App\Enums\AppointmentStatus;
use App\Services\AgendaService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Reschedules a scheduled appointment (RF15).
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
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'fecha' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'hora' => ['sometimes', 'required', 'date_format:H:i'],
            'motivo' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'observaciones' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }

    /**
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

                if ($validator->errors()->hasAny(['fecha', 'hora']) || ! $this->hasAny(['fecha', 'hora'])) {
                    return;
                }

                $reason = $agenda->unavailabilityReason(
                    CarbonImmutable::parse($this->input('fecha', $appointment->fecha->toDateString())),
                    $this->input('hora', $appointment->hora),
                    ignoring: $appointment,
                );

                if ($reason) {
                    $validator->errors()->add($reason['campo'], $reason['mensaje']);
                }
            },
        ];
    }
}
