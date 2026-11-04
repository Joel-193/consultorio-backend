<?php

namespace App\Http\Requests;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexAppointmentRequest extends FormRequest
{
    /**
     * Columns the list can be sorted by (a leading "-" sorts descending).
     *
     * @var list<string>
     */
    public const SORTABLE = ['fecha', 'estado'];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Appointment::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'date' => ['nullable', 'date_format:Y-m-d'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'status' => ['nullable', Rule::enum(AppointmentStatus::class)],
            'patient_id' => ['nullable', 'integer'],
            'sort' => ['nullable', Rule::in([...self::SORTABLE, ...array_map(fn (string $column) => "-{$column}", self::SORTABLE)])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * Requested sort column, or null to keep the default order (date and time ascending).
     */
    public function sortColumn(): ?string
    {
        $sort = $this->validated('sort');

        return $sort === null ? null : ltrim($sort, '-');
    }

    /**
     * Requested sort direction.
     */
    public function sortDirection(): string
    {
        return str_starts_with((string) $this->validated('sort'), '-') ? 'desc' : 'asc';
    }

    /**
     * Direction of the date, time and id ordering: the requested one when
     * sorting by date, ascending otherwise (also the tiebreaker for "estado").
     */
    public function dateDirection(): string
    {
        return $this->sortColumn() === 'fecha' ? $this->sortDirection() : 'asc';
    }
}
