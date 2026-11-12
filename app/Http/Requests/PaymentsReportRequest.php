<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Income report of a month (one row per day) or of a year (one row per month). Every role
 * sees it: they are money totals, without clinical data nor patients.
 */
class PaymentsReportRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'period' => ['required', 'in:month,year'],
            'year' => ['required', 'integer', 'min:2000', 'max:'.today()->year],
            'month' => ['required_if:period,month', 'nullable', 'integer', 'between:1,12'],
            'sin_vacios' => ['nullable', 'boolean'],
        ];
    }

    /**
     * A month that has not started yet has no income to report.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isEmpty() && $this->validated('period') === 'month' && $this->from()->isAfter(today())) {
                    $validator->errors()->add('month', 'No se puede consultar un mes que aún no empieza.');
                }
            },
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
            'period.in' => 'El período debe ser mes o año.',
            'year.max' => 'No se puede consultar un año que aún no empieza.',
            'month.required_if' => 'Elija el mes del reporte.',
        ];
    }

    /**
     * First day of the period.
     */
    public function from(): CarbonImmutable
    {
        $year = (int) $this->input('year');

        return $this->input('period') === 'month'
            ? CarbonImmutable::create($year, (int) $this->input('month'), 1)
            : CarbonImmutable::create($year, 1, 1);
    }

    /**
     * Last day of the period, up to today: the days still to come have no income.
     */
    public function to(): CarbonImmutable
    {
        $end = $this->input('period') === 'month' ? $this->from()->endOfMonth() : $this->from()->endOfYear();

        return $end->min(CarbonImmutable::today())->startOfDay();
    }

    /**
     * Leave out the days (or months) without any payment, not even pending or voided ones.
     */
    public function withoutEmpty(): bool
    {
        return $this->boolean('sin_vacios');
    }

    /**
     * Rows per day for a month and per month for a year.
     *
     * @return 'dia'|'mes'
     */
    public function grouping(): string
    {
        return $this->input('period') === 'month' ? 'dia' : 'mes';
    }
}
