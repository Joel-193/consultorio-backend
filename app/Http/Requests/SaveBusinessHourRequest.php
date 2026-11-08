<?php

namespace App\Http\Requests;

use App\Models\BusinessHour;
use App\Services\AgendaService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Creates or replaces a shift of the business hours (RF26).
 */
class SaveBusinessHourRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $businessHour = $this->route('businessHour');

        return $businessHour
            ? $this->user()->can('update', $businessHour)
            : $this->user()->can('create', BusinessHour::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'dia_semana' => ['required', 'integer', 'between:1,7'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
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
            'dia_semana.between' => 'El día de la semana debe estar entre 1 (lunes) y 7 (domingo).',
            'hora_fin.after' => 'La hora de fin debe ser posterior a la hora de inicio.',
        ];
    }

    /**
     * A weekday allows up to MAX_TURNOS_POR_DIA shifts that must not overlap.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $dia = (int) $this->input('dia_semana');
                $otherShifts = BusinessHour::where('dia_semana', $dia)
                    ->when($this->route('businessHour'), fn ($query, BusinessHour $current) => $query->whereKeyNot($current->getKey()))
                    ->get();

                if ($otherShifts->count() >= BusinessHour::MAX_TURNOS_POR_DIA) {
                    $validator->errors()->add('dia_semana', 'El '.BusinessHour::DIAS[$dia].' ya tiene '.BusinessHour::MAX_TURNOS_POR_DIA.' turnos de atención.');

                    return;
                }

                $start = AgendaService::toMinutes($this->input('hora_inicio'));
                $end = AgendaService::toMinutes($this->input('hora_fin'));
                $overlap = $otherShifts->first(
                    fn (BusinessHour $shift) => $start < AgendaService::toMinutes($shift->hora_fin) && AgendaService::toMinutes($shift->hora_inicio) < $end
                );

                if ($overlap) {
                    $validator->errors()->add('hora_inicio', sprintf(
                        'El turno se cruza con el de %s a %s del %s.',
                        AgendaService::formatTime($overlap->hora_inicio),
                        AgendaService::formatTime($overlap->hora_fin),
                        $overlap->nombreDia(),
                    ));
                }
            },
        ];
    }
}
