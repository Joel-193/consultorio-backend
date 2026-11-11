<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexPaymentRequest extends FormRequest
{
    /**
     * Columns the list can be sorted by (`sort=monto` or `sort=-monto`).
     */
    public const SORTABLE = ['numero_recibo', 'fecha_pago', 'monto'];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Payment::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'patient_id' => ['nullable', 'integer'],
            'consultation_id' => ['nullable', 'integer'],
            'estado' => ['nullable', Rule::enum(PaymentStatus::class)],
            'metodo_pago' => ['nullable', Rule::enum(PaymentMethod::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'sort' => ['nullable', Rule::in([...self::SORTABLE, ...array_map(fn (string $column) => "-{$column}", self::SORTABLE)])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * Requested sort column, or null to keep the default order (most recent first).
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
}
