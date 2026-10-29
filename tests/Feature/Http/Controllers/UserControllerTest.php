<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

it('returns 401 when no token is provided', function () {
    $this->getJson('/api/users')->assertUnauthorized();
});

it('returns 403 when a non-admin user lists users', function () {
    Sanctum::actingAs(User::factory()->medico()->create());

    $this->getJson('/api/users')->assertForbidden();
});

describe('index', function () {
    it('lists users paginated and ordered by name', function () {
        $this->admin->update(['nombre' => 'Mónica']);
        User::factory()->create(['nombre' => 'Zoila']);
        User::factory()->create(['nombre' => 'Ana']);
        Sanctum::actingAs($this->admin);

        $response = $this->getJson('/api/users')
            ->assertOk()
            ->assertJsonPath('meta.total', 3);

        expect($response->json('data.*.nombre'))->toBe(['Ana', 'Mónica', 'Zoila']);
    });
});

describe('store', function () {
    it('creates a user with a hashed password', function () {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/users', [
            'nombre' => 'Nueva Secretaria',
            'email' => 'nueva@consultorio.test',
            'password' => 'secreta123',
            'rol' => 'secretaria',
        ])
            ->assertCreated()
            ->assertJsonPath('data.email', 'nueva@consultorio.test')
            ->assertJsonPath('data.activo', true);

        $user = User::firstWhere('email', 'nueva@consultorio.test');
        expect($user->rol)->toBe(UserRole::Secretaria)
            ->and(Hash::check('secreta123', $user->password))->toBeTrue();
    });

    it('returns 422 for an unknown role or a duplicated email', function () {
        User::factory()->create(['email' => 'repetido@consultorio.test']);
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/users', [
            'nombre' => 'Alguien',
            'email' => 'repetido@consultorio.test',
            'password' => 'secreta123',
            'rol' => 'enfermera',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'rol']);
    });

    it('returns 422 when the required fields are missing', function () {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/users')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nombre', 'email', 'password', 'rol']);
    });

    it('returns 403 when a secretary creates a user', function () {
        Sanctum::actingAs(User::factory()->secretaria()->create());

        $this->postJson('/api/users', [
            'nombre' => 'Intruso',
            'email' => 'intruso@consultorio.test',
            'password' => 'secreta123',
            'rol' => 'admin',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'intruso@consultorio.test']);
    });
});

describe('show', function () {
    it('returns the user without sensitive fields', function () {
        $user = User::factory()->medico()->create();
        Sanctum::actingAs($this->admin);

        $this->getJson("/api/users/{$user->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');
    });
});

describe('update', function () {
    it('changes the role of another user', function () {
        $user = User::factory()->secretaria()->create();
        Sanctum::actingAs($this->admin);

        $this->patchJson("/api/users/{$user->id}", ['rol' => 'medico'])
            ->assertOk()
            ->assertJsonPath('data.rol', 'medico');

        expect($user->fresh()->rol)->toBe(UserRole::Medico);
    });

    it('revokes the tokens of a user when deactivating them', function () {
        $user = User::factory()->create();
        $user->createToken('spa');
        Sanctum::actingAs($this->admin);

        $this->patchJson("/api/users/{$user->id}", ['activo' => false])->assertOk();

        expect($user->fresh()->activo)->toBeFalse()
            ->and($user->tokens()->count())->toBe(0);
    });

    it('returns 422 when an admin changes their own role or deactivates themselves', function () {
        Sanctum::actingAs($this->admin);

        $this->patchJson("/api/users/{$this->admin->id}", ['rol' => 'secretaria', 'activo' => false])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'rol' => 'No puede cambiar su propio rol.',
                'activo' => 'No puede desactivar su propia cuenta.',
            ]);

        expect($this->admin->fresh()->rol)->toBe(UserRole::Admin);
    });
});

describe('destroy', function () {
    it('deactivates the user instead of deleting it and revokes their tokens', function () {
        $user = User::factory()->create();
        $user->createToken('spa');
        Sanctum::actingAs($this->admin);

        $this->deleteJson("/api/users/{$user->id}")->assertNoContent();

        expect($user->fresh())->not->toBeNull()
            ->and($user->fresh()->activo)->toBeFalse()
            ->and($user->tokens()->count())->toBe(0);
    });

    it('returns 403 when an admin deactivates themselves', function () {
        Sanctum::actingAs($this->admin);

        $this->deleteJson("/api/users/{$this->admin->id}")->assertForbidden();

        expect($this->admin->fresh()->activo)->toBeTrue();
    });
});
