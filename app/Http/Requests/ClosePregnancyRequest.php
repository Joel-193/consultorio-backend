<?php

namespace App\Http\Requests;

use App\Enums\PregnancyClosureReason;
use App\Enums\PregnancyStatus;
use App\Models\Pregnancy;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Close an ongoing pregnancy with its reason (birth, loss, abandonment, transfer
 * or other) and date. A closure made by mistake is corrected with PUT, or
 * undone by reopening the pregnancy (PUT estado en_curso).
 */
class ClosePregnancyRequest extends FormRequest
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
            'motivo_cierre' => ['required', Rule::enum(PregnancyClosureReason::class)],
            'fecha_cierre' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'observaciones_cierre' => ['nullable', 'string', 'max:5000'],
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
                /** @var Pregnancy $pregnancy */
                $pregnancy = $this->route('pregnancy');

                if ($pregnancy->estado !== PregnancyStatus::EnCurso) {
                    $validator->errors()->add('estado', 'El embarazo ya está cerrado. Corrija el cierre con la edición del embarazo.');

                    return;
                }

                if ($validator->errors()->hasAny(['motivo_cierre', 'fecha_cierre'])) {
                    return;
                }

                StorePregnancyRequest::validatePregnancy($validator, $pregnancy->patient_id, [
                    'fum' => $pregnancy->fum->toDateString(),
                    'estado' => PregnancyStatus::Finalizado,
                    'motivo_cierre' => $this->enum('motivo_cierre', PregnancyClosureReason::class),
                    'fecha_cierre' => $this->input('fecha_cierre'),
                    'observaciones_cierre' => $this->input('observaciones_cierre'),
                ], ongoingKey: 'estado', current: $pregnancy, closing: true);
            },
        ];
    }
}
