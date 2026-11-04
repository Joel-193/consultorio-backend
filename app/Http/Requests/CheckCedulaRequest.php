<?php

namespace App\Http\Requests;

use App\Models\Patient;
use App\Rules\CedulaEcuatoriana;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Checks whether a cédula can be used for a new patient. Only those who can
 * register patients (the secretary) may ask.
 */
class CheckCedulaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Patient::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'cedula' => ['required', 'string', new CedulaEcuatoriana],
        ];
    }
}
