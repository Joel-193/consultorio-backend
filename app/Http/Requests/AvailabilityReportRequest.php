<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Carbon\CarbonImmutable;

/**
 * Availability of the agenda of a month (one row per day) or a year (one row per month).
 * Administrator and physician only. Unlike income, it reaches the end of the period: the
 * planned absences and closures count too.
 */
class AvailabilityReportRequest extends PaymentsReportRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->hasRole(UserRole::Admin, UserRole::Medico);
    }

    /**
     * Future months of the year are allowed.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [];
    }

    /**
     * Last day of the period, even if it has not arrived yet.
     */
    public function to(): CarbonImmutable
    {
        return $this->input('period') === 'month' ? $this->from()->endOfMonth()->startOfDay() : $this->from()->endOfYear()->startOfDay();
    }
}
