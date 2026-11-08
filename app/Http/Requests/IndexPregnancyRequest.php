<?php

namespace App\Http\Requests;

use App\Enums\PregnancyRisk;
use App\Enums\PregnancyStatus;
use App\Models\Pregnancy;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexPregnancyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Pregnancy::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'patient_id' => ['nullable', 'integer'],
            'estado' => ['nullable', Rule::enum(PregnancyStatus::class)],
            'riesgo' => ['nullable', Rule::enum(PregnancyRisk::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
