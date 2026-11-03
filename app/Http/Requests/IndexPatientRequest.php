<?php

namespace App\Http\Requests;

use App\Enums\MaritalStatus;
use App\Models\Patient;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexPatientRequest extends FormRequest
{
    /**
     * Columns the list can be sorted by (a leading "-" sorts descending).
     *
     * @var list<string>
     */
    public const SORTABLE = ['numero_historia', 'apellidos', 'cedula', 'fecha_nacimiento', 'created_at'];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Patient::class);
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
            'numero_historia' => ['nullable', 'string', 'max:20'],
            'cedula' => ['nullable', 'string', 'max:10'],
            'estado_civil' => ['nullable', Rule::enum(MaritalStatus::class)],
            'sort' => ['nullable', Rule::in([...self::SORTABLE, ...array_map(fn (string $column) => "-{$column}", self::SORTABLE)])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * Requested sort column, or null to keep the default order (surname, names).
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
