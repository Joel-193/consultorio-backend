<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateUserPhotoRequest extends FormRequest
{
    /**
     * Admins change any photo; everyone else only their own.
     */
    public function authorize(): bool
    {
        return $this->user()->can('updatePhoto', $this->route('user'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // The SPA sends 256×256; the size cap keeps GET /users light if someone skips it.
            'foto' => ['required', 'file', 'mimes:png,jpg,jpeg', 'max:1024', 'dimensions:max_width=512,max_height=512'],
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
            'foto.required' => 'Seleccione una imagen.',
            'foto.mimes' => 'Solo se permiten imágenes PNG o JPG.',
            'foto.max' => 'La imagen supera 1 MB.',
            'foto.dimensions' => 'La imagen debe medir como máximo 512×512 píxeles.',
        ];
    }
}
