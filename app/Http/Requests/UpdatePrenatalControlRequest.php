<?php

namespace App\Http\Requests;

use App\Models\PrenatalControl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Corrections of a prenatal control: its date (unless it comes from a
 * consultation) and its measurements. The pregnancy and the consultation cannot be changed.
 */
class UpdatePrenatalControlRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('pregnancy'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'fecha' => ['sometimes', 'required', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:today'],
            ...StorePrenatalControlRequest::measurementRules(),
        ];
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var PrenatalControl $control */
                $control = $this->route('prenatalControl');

                StorePrenatalControlRequest::validatePressure(
                    $validator,
                    $this->exists('presion_sistolica') ? $this->input('presion_sistolica') : $control->presion_sistolica,
                    $this->exists('presion_diastolica') ? $this->input('presion_diastolica') : $control->presion_diastolica,
                );

                if (! $this->filled('fecha') || $validator->errors()->has('fecha') || $this->input('fecha') === $control->fecha->toDateString()) {
                    return;
                }

                if ($control->consultation_id !== null) {
                    $validator->errors()->add('fecha', 'La fecha de un control vinculado a una consulta no se puede cambiar.');

                    return;
                }

                StorePrenatalControlRequest::validateDateWithinPregnancy($validator, $this->route('pregnancy'), $this->input('fecha'));
            },
        ];
    }
}
