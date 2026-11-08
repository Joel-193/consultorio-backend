<?php

namespace App\Http\Requests;

use App\Models\ScheduleBlock;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Range of a block about to be created or edited, to warn how many appointments fall inside.
 */
class PreviewScheduleBlockRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', ScheduleBlock::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'fecha_inicio' => ['required', 'date_format:Y-m-d'],
            'fecha_fin' => ['required', 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
            'hora_inicio' => ['nullable', 'required_with:hora_fin', 'date_format:H:i'],
            'hora_fin' => ['nullable', 'required_with:hora_inicio', 'date_format:H:i', 'after:hora_inicio'],
        ];
    }

    /**
     * Unsaved block with the requested range.
     */
    public function block(): ScheduleBlock
    {
        return new ScheduleBlock($this->validated());
    }
}
