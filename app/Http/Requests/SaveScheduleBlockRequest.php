<?php

namespace App\Http\Requests;

use App\Models\ScheduleBlock;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Creates or replaces a blocked period of the agenda (RF27).
 */
class SaveScheduleBlockRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $scheduleBlock = $this->route('scheduleBlock');

        return $scheduleBlock
            ? $this->user()->can('update', $scheduleBlock)
            : $this->user()->can('create', ScheduleBlock::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isCreating = $this->route('scheduleBlock') === null;

        return [
            'fecha_inicio' => ['required', 'date_format:Y-m-d', ...($isCreating ? ['after_or_equal:today'] : [])],
            'fecha_fin' => ['required', 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
            'hora_inicio' => ['nullable', 'required_with:hora_fin', 'date_format:H:i'],
            'hora_fin' => ['nullable', 'required_with:hora_inicio', 'date_format:H:i', 'after:hora_inicio'],
            'motivo' => ['required', 'string', 'max:255'],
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
            'fecha_inicio.after_or_equal' => 'No se pueden crear bloqueos en fechas pasadas.',
            'fecha_fin.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
            'hora_fin.after' => 'La hora de fin debe ser posterior a la hora de inicio.',
        ];
    }
}
