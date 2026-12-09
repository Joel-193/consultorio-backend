<?php

namespace App\Http\Requests;

use App\Enums\AppointmentStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Records the outcome of a scheduled appointment: attended, no-show or cancelled (RF16).
 */
class UpdateAppointmentStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('updateStatus', $this->route('appointment'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::enum(AppointmentStatus::class)->except(AppointmentStatus::Programada)],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $appointment = $this->route('appointment');
                $estado = AppointmentStatus::from($this->input('estado'));

                if ($appointment->estado !== AppointmentStatus::Programada) {
                    $validator->errors()->add('estado', 'Solo se puede cambiar el estado de una cita programada.');
                } elseif ($estado !== AppointmentStatus::Cancelada && $appointment->fecha->isFuture()) {
                    $validator->errors()->add('estado', 'No se puede marcar como atendida o no asistió una cita de una fecha futura.');
                } elseif ($estado !== AppointmentStatus::Cancelada && $appointment->fecha->isToday() && now()->format('H:i:s') < $appointment->hora_inicio) {
                    $validator->errors()->add('estado', 'No se puede marcar como atendida o no asistió antes de la hora de inicio de la cita.');
                }
            },
        ];
    }
}
