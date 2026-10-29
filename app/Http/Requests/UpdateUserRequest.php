<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('user'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isUpdatingSelf = $this->user()->is($this->route('user'));

        return [
            'nombre' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($this->route('user'))],
            'password' => ['sometimes', 'required', 'string', Password::defaults()],
            'rol' => ['sometimes', 'required', Rule::enum(UserRole::class), Rule::prohibitedIf($isUpdatingSelf)],
            'activo' => ['sometimes', 'boolean', Rule::prohibitedIf($isUpdatingSelf)],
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
            'rol.prohibited' => 'No puede cambiar su propio rol.',
            'activo.prohibited' => 'No puede desactivar su propia cuenta.',
        ];
    }
}
