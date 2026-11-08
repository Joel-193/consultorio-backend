<?php

namespace App\Http\Requests;

use App\Enums\ScheduleBlockStatus;
use App\Enums\ScheduleBlockType;
use App\Models\ScheduleBlock;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filters of the block lists. Each panel asks only for what it shows; the range comes from,
 * in order: `periodo`, `from`/`to`, or a default (current month for closures, today onwards
 * otherwise; no date limit when searching or filtering by status without dates).
 */
class IndexScheduleBlockRequest extends FormRequest
{
    /** `periodo` values: today, the next 7 days, the current calendar month, or N months from/until today. */
    public const array PERIODOS = ['hoy', 'semana', 'mes', '1m', '3m', '6m', '1a'];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', ScheduleBlock::class);
    }

    /**
     * Accept `periodos=1m,3m` as well as `periodos[]=1m&periodos[]=3m`.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('periodos'))) {
            $this->merge(['periodos' => array_values(array_filter(explode(',', $this->input('periodos'))))]);
        }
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
            'periodo' => ['nullable', Rule::in([...self::PERIODOS, 'auto'])],
            'periodos' => ['required_if:periodo,auto', 'array', 'min:1'],
            'periodos.*' => [Rule::in(self::PERIODOS)],
            'hacia' => ['nullable', Rule::in(['adelante', 'atras'])],
            'tipo' => ['nullable', Rule::enum(ScheduleBlockType::class)],
            'estado' => ['nullable', Rule::in([...array_column(ScheduleBlockStatus::cases(), 'value'), 'vigente', 'todos'])],
            'search' => ['nullable', 'string', 'max:100'],
            'mias' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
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
            'periodo.in' => 'El período debe ser hoy, semana, mes, 1m, 3m, 6m, 1a o auto.',
            'periodos.required_if' => 'Indique los períodos que se prueban con periodo=auto.',
            'periodos.*.in' => 'Cada período debe ser hoy, semana, mes, 1m, 3m, 6m o 1a.',
            'estado.in' => 'El estado debe ser proximo, en_curso, pasado, vigente o todos.',
        ];
    }

    /**
     * Periods tried in order with `periodo=auto`: the first one with blocks is used, or the first
     * one when none has any. Empty when the period is fixed.
     *
     * @return list<string>
     */
    public function autoPeriods(): array
    {
        return $this->validated('periodo') === 'auto' ? array_values($this->validated('periodos')) : [];
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function range(?string $periodo = null): array
    {
        $today = CarbonImmutable::today();
        $periodo ??= $this->validated('periodo');

        if ($periodo !== null && $periodo !== 'auto') {
            return match ($periodo) {
                'hoy' => [$today, $today],
                'semana' => [$today, $today->addDays(6)],
                'mes' => [$today->startOfMonth(), $today->endOfMonth()->startOfDay()],
                default => $this->monthsFromToday(['1m' => 1, '3m' => 3, '6m' => 6, '1a' => 12][$periodo]),
            };
        }

        if ($this->filled('from') || $this->filled('to')) {
            return [
                CarbonImmutable::parse($this->validated('from') ?? '0001-01-01'),
                CarbonImmutable::parse($this->validated('to') ?? '9999-12-31'),
            ];
        }

        if ($this->filled('search') || $this->filled('estado')) {
            return [CarbonImmutable::parse('0001-01-01'), CarbonImmutable::parse('9999-12-31')];
        }

        if ($this->type() === ScheduleBlockType::CierreConsultorio) {
            return [$today->startOfMonth(), $today->endOfMonth()->startOfDay()];
        }

        return [$today, CarbonImmutable::parse('9999-12-31')];
    }

    public function type(): ?ScheduleBlockType
    {
        return ScheduleBlockType::tryFrom($this->validated('tipo') ?? '');
    }

    /**
     * Requested status, "vigente" (upcoming or in progress) or "todos" (any status; without
     * dates it lifts the default date limit).
     */
    public function status(): ScheduleBlockStatus|string|null
    {
        $estado = $this->validated('estado');

        return in_array($estado, ['vigente', 'todos'], true) ? $estado : ScheduleBlockStatus::tryFrom($estado ?? '');
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function monthsFromToday(int $months): array
    {
        $today = CarbonImmutable::today();

        return $this->validated('hacia') === 'atras'
            ? [$today->subMonthsNoOverflow($months), $today]
            : [$today, $today->addMonthsNoOverflow($months)];
    }
}
