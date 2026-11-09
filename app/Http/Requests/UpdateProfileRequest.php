<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    /**
     * Any authenticated user can edit their own name and phone.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Only name and phone; email, role and status stay with the admin.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255'],
            'telefono' => ['required', ...User::TELEFONO_RULES],
        ];
    }
}
