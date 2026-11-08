<?php

namespace App\Http\Requests;

use App\Models\ConsultationType;
use App\Services\AgendaService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creates or edits a consultation type (administrator only).
 */
class SaveConsultationTypeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $consultationType = $this->route('consultationType');

        return $consultationType
            ? $this->user()->can('update', $consultationType)
            : $this->user()->can('create', ConsultationType::class);
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nombre'))) {
            $this->merge(['nombre' => trim($this->input('nombre'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isCreating = $this->route('consultationType') === null;

        return [
            'nombre' => [
                ...($isCreating ? ['required'] : ['sometimes', 'required']),
                'string',
                'max:100',
                Rule::unique('consultation_types', 'nombre')->ignore($this->route('consultationType')),
            ],
            'duracion_minutos' => ['sometimes', 'nullable', 'integer', 'min:'.AgendaService::PASO_MINUTOS, 'max:720', 'multiple_of:'.AgendaService::PASO_MINUTOS],
            'activo' => ['sometimes', 'boolean'],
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
            'nombre.unique' => 'Ya existe un tipo de consulta con ese nombre.',
            'duracion_minutos.multiple_of' => 'La duración debe ser múltiplo de 15 minutos.',
            'duracion_minutos.min' => 'La duración debe ser de al menos 15 minutos.',
            'duracion_minutos.max' => 'La duración no puede superar las 12 horas.',
        ];
    }
}
