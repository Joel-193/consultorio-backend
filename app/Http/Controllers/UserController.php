<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    /**
     * Display a listing of the users.
     */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);

        return UserResource::collection(User::orderBy('nombre')->paginate());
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
     * Update the specified user. Deactivating a user revokes their tokens.
     */
    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $user->update($request->validated());

        if (! $user->activo) {
            $user->tokens()->delete();
        }

        return new UserResource($user);
    }

    /**
     * Deactivate the specified user. Users are never deleted because clinical
     * and payment records reference them.
     */
    public function destroy(User $user): Response
    {
        Gate::authorize('delete', $user);

        $user->update(['activo' => false]);
        $user->tokens()->delete();

        return response()->noContent();
    }
}
