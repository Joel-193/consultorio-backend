<?php

namespace App\Http\Requests;

use App\Models\MedicalHistory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateMedicalHistoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('patient')->medicalHistory ?? new MedicalHistory);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'menarquia' => ['nullable', 'integer', 'between:8,20'],
            'ciclos' => ['nullable', 'string', 'max:255'],
            'gestas' => ['sometimes', 'integer', 'between:0,30'],
            'partos' => ['sometimes', 'integer', 'between:0,30'],
            'abortos' => ['sometimes', 'integer', 'between:0,30'],
            'cesareas' => ['sometimes', 'integer', 'between:0,30'],
            'fum' => ['nullable', 'date', 'before_or_equal:today'],
            'metodo_anticonceptivo' => ['nullable', 'string', 'max:255'],
            'ultimo_pap' => ['nullable', 'date', 'before_or_equal:today'],
            'alergias' => ['nullable', 'string', 'max:5000'],
            'antecedentes_patologicos' => ['nullable', 'string', 'max:5000'],
            'antecedentes_familiares' => ['nullable', 'string', 'max:5000'],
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
            'fum.before_or_equal' => 'La FUM no puede ser una fecha futura.',
            'ultimo_pap.before_or_equal' => 'La fecha del último PAP no puede ser futura.',
        ];
    }

    /**
     * Gestas must cover every pregnancy outcome (partos + abortos + cesáreas);
     * it can be higher because of a current or ectopic pregnancy.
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

                $history = $this->route('patient')->medicalHistory;
                $value = fn (string $field): int => (int) $this->input($field, $history?->{$field} ?? 0);

                if ($value('gestas') < $value('partos') + $value('abortos') + $value('cesareas')) {
                    $validator->errors()->add('gestas', 'Las gestas no pueden ser menos que la suma de partos, abortos y cesáreas.');
                }
            },
        ];
    }
}
