<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Route::middleware(['api', 'auth:sanctum', 'role:medico,admin'])
        ->get('/api/_test/clinico', fn () => response()->json(['ok' => true]));
});

it('allows a user whose role is listed', function (string $rol) {
    Sanctum::actingAs(User::factory()->create(['rol' => $rol]));

    $this->getJson('/api/_test/clinico')->assertOk();
})->with(['medico', 'admin']);

it('returns 403 for a user whose role is not listed', function () {
    Sanctum::actingAs(User::factory()->secretaria()->create());

    $this->getJson('/api/_test/clinico')
        ->assertForbidden()
        ->assertJsonPath('message', 'No tiene permiso para acceder a este recurso.');
});
