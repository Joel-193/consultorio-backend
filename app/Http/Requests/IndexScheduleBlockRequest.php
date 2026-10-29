<?php

namespace App\Http\Requests;

use App\Models\ScheduleBlock;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
        ];
    }

    /**
     * Start of the range; defaults to today so past blocks are hidden.
     */
    public function from(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->validated('from') ?? today());
    }

    /**
     * End of the range; open-ended by default.
     */
    public function to(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->validated('to') ?? '9999-12-31');
    }
}
