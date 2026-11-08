<?php

namespace App\Http\Requests;

use App\Enums\ScheduleBlockStatus;
use App\Enums\ScheduleBlockType;
use App\Models\ScheduleBlock;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexScheduleBlockRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', ScheduleBlock::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'tipo' => ['nullable', Rule::enum(ScheduleBlockType::class)],
            'estado' => ['nullable', Rule::enum(ScheduleBlockStatus::class)],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * Start of the range; defaults to today so past blocks are hidden, unless a status is
     * requested (past blocks are the history).
     */
    public function from(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->validated('from') ?? ($this->status() ? '0001-01-01' : today()));
    }

    /**
     * End of the range; open-ended by default.
     */
    public function to(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->validated('to') ?? '9999-12-31');
    }

    public function type(): ?ScheduleBlockType
    {
        return ScheduleBlockType::tryFrom($this->validated('tipo') ?? '');
    }

    public function status(): ?ScheduleBlockStatus
    {
        return ScheduleBlockStatus::tryFrom($this->validated('estado') ?? '');
    }
}
