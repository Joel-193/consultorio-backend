<?php

namespace App\Http\Requests;

use App\Enums\ScheduleBlockStatus;
use App\Enums\ScheduleBlockType;
use App\Models\ScheduleBlock;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Creates or replaces a blocked period of the agenda (RF27). Clinic closures are always whole
 * days. A block in progress keeps its start; a past one cannot be changed (checked in the controller).
 */
class SaveScheduleBlockRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $scheduleBlock = $this->route('scheduleBlock');

        return $scheduleBlock
            ? $this->user()->can('update', $scheduleBlock)
            : $this->user()->can('create', ScheduleBlock::class);
    }

    /**
     * Type of the block being saved: the stored one when editing, the role's one when creating.
     */
    public function blockType(): ScheduleBlockType
    {
        return $this->route('scheduleBlock')?->tipo ?? ScheduleBlockType::forRole($this->user()->rol);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isCreating = $this->route('scheduleBlock') === null;
        $isClosure = $this->blockType() === ScheduleBlockType::CierreConsultorio;

        return [
            'tipo' => ['sometimes', Rule::in([$this->blockType()->value])],
            'fecha_inicio' => ['required', 'date_format:Y-m-d', ...($isCreating ? ['after_or_equal:today'] : [])],
            'fecha_fin' => ['required', 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
            'hora_inicio' => $isClosure ? ['prohibited'] : ['nullable', 'required_with:hora_fin', 'date_format:H:i'],
            'hora_fin' => $isClosure ? ['prohibited'] : ['nullable', 'required_with:hora_inicio', 'date_format:H:i', 'after:hora_inicio'],
            'motivo' => ['required', 'string', 'max:255'],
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
            'tipo.in' => $this->blockType() === ScheduleBlockType::CierreConsultorio
                ? 'El administrador solo registra cierres del consultorio.'
                : 'El médico solo registra ausencias.',
            'fecha_inicio.after_or_equal' => 'No se pueden crear bloqueos en fechas pasadas.',
            'fecha_fin.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
            'hora_inicio.prohibited' => 'Los cierres del consultorio son siempre por días completos.',
            'hora_fin.prohibited' => 'Los cierres del consultorio son siempre por días completos.',
            'hora_fin.after' => 'La hora de fin debe ser posterior a la hora de inicio.',
        ];
    }

    /**
     * A physician absence lasts at most MAX_DURACION_BLOQUEO_MEDICO_MESES. A block in progress
     * keeps its start and must still end in the future.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['fecha_inicio', 'fecha_fin']) || $this->blockType() !== ScheduleBlockType::AusenciaMedico) {
                    return;
                }

                $maxEnd = ScheduleBlock::maxAbsenceEnd(CarbonImmutable::parse($this->input('fecha_inicio')));

                if (CarbonImmutable::parse($this->input('fecha_fin'))->gt($maxEnd)) {
                    $meses = ScheduleBlock::MAX_DURACION_BLOQUEO_MEDICO_MESES;
                    $validator->errors()->add('fecha_fin', 'Un bloqueo no puede durar más de '.($meses === 1 ? '1 mes' : "{$meses} meses").'.');
                }
            },
            function (Validator $validator): void {
                $block = $this->route('scheduleBlock');

                if (! $block || $block->status() !== ScheduleBlockStatus::EnCurso || $validator->errors()->isNotEmpty()) {
                    return;
                }

                $sameStart = $this->input('fecha_inicio') === $block->fecha_inicio->toDateString()
                    && $this->input('hora_inicio') === ($block->hora_inicio ? substr($block->hora_inicio, 0, 5) : null);

                if (! $sameStart) {
                    $validator->errors()->add('fecha_inicio', 'Este bloqueo ya empezó: no se puede cambiar su inicio. Use «Terminar ahora» para acortarlo.');

                    return;
                }

                $end = $this->input('hora_fin')
                    ? CarbonImmutable::parse($this->input('fecha_fin').' '.$this->input('hora_fin'))
                    : CarbonImmutable::parse($this->input('fecha_fin'))->addDay();

                if ($end->lte(now())) {
                    $validator->errors()->add('fecha_fin', 'El nuevo fin ya pasó. Use «Terminar ahora» para acortarlo hasta este momento.');
                }
            },
        ];
    }
}
