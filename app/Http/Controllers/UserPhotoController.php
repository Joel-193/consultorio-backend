<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateUserPhotoRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Profile photo of a user, kept in the database as a data URI.
 */
class UserPhotoController extends Controller
{
    /**
     * Replace the user's photo.
     */
    public function update(UpdateUserPhotoRequest $request, User $user): UserResource
    {
        $file = $request->file('foto');

        $user->update([
            'foto' => 'data:'.$file->getMimeType().';base64,'.base64_encode($file->getContent()),
        ]);

        return new UserResource($user);
    }

    /**
     * Remove the user's photo (the SPA falls back to the initials).
     */
    public function destroy(User $user): UserResource
    {
        Gate::authorize('updatePhoto', $user);

        $user->update(['foto' => null]);

        return new UserResource($user);
    }
}
