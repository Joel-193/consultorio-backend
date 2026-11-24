<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Appointments report (RF23) of a month (one row per day) or of a year (one row per month).
 * Unlike the income report it reaches the end of the period and admits months of the next
 * year: appointments are scheduled ahead. Every role sees it: they are totals, without patients.
 */
class AppointmentsReportRequest extends PaymentsReportRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'year' => ['required', 'integer', 'min:2000', 'max:'.(today()->year + 1)],
        ];
    }

    /**
     * A month ahead is valid: the agenda already has appointments there.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'year.max' => 'No se puede consultar un año posterior al próximo.',
        ];
    }

    /**
     * Last day of the period, even when it is still to come.
     */
    public function to(): CarbonImmutable
    {
        return $this->input('period') === 'month' ? $this->from()->endOfMonth()->startOfDay() : $this->from()->endOfYear()->startOfDay();
    }
}
