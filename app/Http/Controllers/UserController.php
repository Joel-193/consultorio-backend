<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexUserRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    /**
     * List users: general search (name or email), role and status filters, and sorting.
     */
    public function index(IndexUserRequest $request): AnonymousResourceCollection
    {
        $users = User::query()
            ->when($request->validated('search'), fn ($query, string $search) => $query->search($search))
            ->when($request->validated('rol'), fn ($query, string $rol) => $query->where('rol', $rol))
            ->when($request->filled('activo'), fn ($query) => $query->where('activo', $request->boolean('activo')))
            ->when($request->sortColumn(), fn ($query, string $column) => $query->orderBy($column, $request->sortDirection()))
            ->orderBy('nombre')
            ->orderBy('id')
            ->paginate($request->validated('per_page', 15))
            ->withQueryString();

        return UserResource::collection($users);
    }

    /**
     * Store a newly created user.
     */
    public function store(StoreUserRequest $request): UserResource
    {
        return new UserResource(User::create($request->validated()));
    }

    /**
     * Display the specified user.
     */
    public function show(User $user): UserResource
    {
        Gate::authorize('view', $user);

        return new UserResource($user);
    }

    /**
     * Update the specified user. Deactivating a user or resetting their password revokes their tokens.
     */
    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $user->fill($request->validated());
        AuditLog::saveAudited($user, $request);

        if (! $user->activo || $request->has('password')) {
            $user->tokens()->delete();
        }

        return new UserResource($user);
    }

    /**
     * Deactivate the specified user. Users are never deleted because clinical
     * and payment records reference them.
     */
    public function destroy(Request $request, User $user): Response
    {
        Gate::authorize('delete', $user);

        $user->activo = false;
        AuditLog::saveAudited($user, $request);
        $user->tokens()->delete();

        return response()->noContent();
    }
}
