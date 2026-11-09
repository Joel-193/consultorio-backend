<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexUserRequest extends FormRequest
{
    /**
     * Columns the list can be sorted by (a leading "-" sorts descending).
     *
     * @var list<string>
     */
    public const SORTABLE = ['nombre', 'email', 'rol', 'created_at'];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', User::class);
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
            'rol' => ['nullable', Rule::enum(UserRole::class)],
            'activo' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in([...self::SORTABLE, ...array_map(fn (string $column) => "-{$column}", self::SORTABLE)])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * Requested sort column, or null to keep the default order (name).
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
