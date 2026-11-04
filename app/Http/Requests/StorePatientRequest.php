<?php

namespace App\Http\Requests;

use App\Enums\MaritalStatus;
use App\Models\Patient;
use App\Rules\CedulaEcuatoriana;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StorePatientRequest extends FormRequest
{
    /**
     * Error code sent when the cédula belongs to a soft deleted patient.
     */
    public const TRASHED_PATIENT_CODE = 'paciente_eliminado';

    /**
     * Soft deleted patient that already holds the given cédula, if any.
     */
    private ?Patient $trashedPatient = null;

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
            'numero_historia' => ['nullable', 'string', 'max:20', Rule::unique('patients')],
            'cedula' => ['required', 'string', new CedulaEcuatoriana, Rule::unique('patients')->withoutTrashed()],
            'nombres' => ['required', 'string', 'max:255'],
            'apellidos' => ['required', 'string', 'max:255'],
            'fecha_nacimiento' => ['required', 'date', 'before_or_equal:today'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'ocupacion' => ['nullable', 'string', 'max:255'],
            'estado_civil' => ['nullable', Rule::enum(MaritalStatus::class)],
        ];
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * A cédula of a deleted patient stays taken (one person, one clinical
     * record), so the patient must be restored instead of registered again.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('cedula')) {
                    return;
                }

                $this->trashedPatient = Patient::onlyTrashed()->where('cedula', $this->input('cedula'))->first();

                if ($this->trashedPatient) {
                    $validator->errors()->add('cedula', 'Esta cédula pertenece a un paciente eliminado.');
                }
            },
        ];
    }

    /**
     * Add a distinguishable error code when the cédula belongs to a deleted
     * patient, with the patient's id only if the user may restore it.
     */
    protected function failedValidation(Validator $validator): void
    {
        if (! $this->trashedPatient) {
            parent::failedValidation($validator);
        }

        throw new ValidationException($validator, response()->json([
            'message' => (new ValidationException($validator))->getMessage(),
            'codigo' => self::TRASHED_PATIENT_CODE,
            ...($this->user()->can('restore', $this->trashedPatient) ? ['patient_id' => $this->trashedPatient->id] : []),
            'errors' => $validator->errors(),
        ], 422));
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cedula.unique' => 'Ya existe un paciente registrado con esta cédula.',
            'fecha_nacimiento.before_or_equal' => 'La fecha de nacimiento no puede ser futura.',
        ];
    }
}
