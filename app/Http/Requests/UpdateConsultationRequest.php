<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Corrections of a consultation: only its clinical fields. The patient, the
 * appointment and the date cannot be changed.
 */
class UpdateConsultationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('consultation'));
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
            'motivo' => ['sometimes', 'required', 'string', 'max:5000'],
            'examen_fisico' => ['nullable', 'string', 'max:5000'],
            'diagnostico' => ['sometimes', 'required', 'string', 'max:5000'],
            'cie10' => ['nullable', 'string', 'regex:'.StoreConsultationRequest::CIE10_PATTERN],
            'tratamiento' => ['nullable', 'string', 'max:5000'],
            'indicaciones' => ['nullable', 'string', 'max:5000'],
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
            'cie10.regex' => StoreConsultationRequest::CIE10_MESSAGE,
        ];
    }
}
