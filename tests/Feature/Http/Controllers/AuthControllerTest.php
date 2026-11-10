<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

describe('login', function () {
    it('returns a bearer token that expires in 8 hours for valid credentials', function () {
        $this->freezeTime();
        $user = User::factory()->medico()->create(['email' => 'medico@consultorio.test']);

        $response = $this->postJson('/api/login', [
            'email' => 'medico@consultorio.test',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('expires_at', now()->addHours(8)->toIso8601String())
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.rol', 'medico')
            ->assertJsonMissingPath('user.password');

        expect($user->tokens()->count())->toBe(1);
    });

    it('returns 422 with a spanish message for a wrong password', function () {
        User::factory()->create(['email' => 'secretaria@consultorio.test']);

        $this->postJson('/api/login', ['email' => 'secretaria@consultorio.test', 'password' => 'incorrecta'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Estas credenciales no coinciden con nuestros registros.']);
    });

    it('returns 422 for an inactive user with valid credentials', function () {
        User::factory()->inactivo()->create(['email' => 'inactivo@consultorio.test']);

        $this->postJson('/api/login', ['email' => 'inactivo@consultorio.test', 'password' => 'password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    });

    it('returns 422 when the credentials are missing', function () {
        $this->postJson('/api/login')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    });

    it('returns 429 after five failed attempts in one minute', function () {
        User::factory()->create(['email' => 'secretaria@consultorio.test']);
        $credentials = ['email' => 'secretaria@consultorio.test', 'password' => 'incorrecta'];

        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/login', $credentials)->assertUnprocessable();
        }

        $this->postJson('/api/login', $credentials)->assertTooManyRequests();
    });
});

describe('me', function () {
    it('returns the authenticated user', function () {
        $user = User::factory()->secretaria()->create();
        $token = $user->createToken('spa')->plainTextToken;

        $this->withToken($token)->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.rol', 'secretaria');
    });

    it('returns 401 with a spanish message when no token is provided', function () {
        $this->getJson('/api/me')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'No autenticado.');
    });

    it('returns 401 when the token is older than 8 hours', function () {
        $token = User::factory()->create()->createToken('spa')->plainTextToken;

        $this->travel(8)->hours();
        $this->travel(1)->minutes();

        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    });
});

describe('logout', function () {
    it('revokes the current token', function () {
        $user = User::factory()->create();
        $token = $user->createToken('spa')->plainTextToken;

        $this->withToken($token)->postJson('/api/logout')->assertNoContent();

        expect($user->tokens()->count())->toBe(0);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    });
});

describe('password', function () {
    it('changes the password, keeps the current token and revokes the others', function () {
        $user = User::factory()->create();
        $current = $user->createToken('spa')->plainTextToken;
        $user->createToken('otro-dispositivo');

        $this->withToken($current)->putJson('/api/me/password', [
            'current_password' => 'password',
            'password' => 'nueva-clave',
            'password_confirmation' => 'nueva-clave',
        ])->assertNoContent();

        expect(Hash::check('nueva-clave', $user->fresh()->password))->toBeTrue()
            ->and($user->tokens()->count())->toBe(1);

        $this->app['auth']->forgetGuards();
        $this->withToken($current)->getJson('/api/me')->assertOk();
    });

    it('returns 422 when the current password is wrong', function () {
        $user = User::factory()->create();
        $token = $user->createToken('spa')->plainTextToken;

        $this->withToken($token)->putJson('/api/me/password', [
            'current_password' => 'equivocada',
            'password' => 'nueva-clave',
            'password_confirmation' => 'nueva-clave',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password' => 'La contraseña actual no es correcta.']);

        expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
    });

    it('returns 422 when the confirmation does not match or the password is reused', function () {
        $user = User::factory()->create();
        $token = $user->createToken('spa')->plainTextToken;

        $this->withToken($token)->putJson('/api/me/password', [
            'current_password' => 'password',
            'password' => 'password',
            'password_confirmation' => 'otra-cosa',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    });

    it('returns 429 after six attempts in one minute', function () {
        $user = User::factory()->create();
        $token = $user->createToken('spa')->plainTextToken;
        $payload = ['current_password' => 'equivocada', 'password' => 'nueva-clave', 'password_confirmation' => 'nueva-clave'];

        foreach (range(1, 6) as $attempt) {
            $this->withToken($token)->putJson('/api/me/password', $payload)->assertUnprocessable();
        }

        $this->withToken($token)->putJson('/api/me/password', $payload)->assertTooManyRequests();
    });

    it('revokes every token when the current one is not a personal access token', function () {
        $user = User::factory()->create();
        $user->createToken('otro-dispositivo');
        Sanctum::actingAs($user);

        $this->putJson('/api/me/password', [
            'current_password' => 'password',
            'password' => 'nueva-clave',
            'password_confirmation' => 'nueva-clave',
        ])->assertNoContent();

        expect($user->tokens()->count())->toBe(0);
    });

    it('returns 401 without a token', function () {
        $this->putJson('/api/me/password')->assertUnauthorized();
    });
});

describe('profile', function () {
    it('lets any user change their own name and phone', function () {
        $user = User::factory()->secretaria()->create(['email' => 'yo@consultorio.test']);
        Sanctum::actingAs($user);

        $this->putJson('/api/me', ['nombre' => 'María José Vera', 'telefono' => '0998887766'])
            ->assertOk()
            ->assertJsonPath('data.nombre', 'María José Vera')
            ->assertJsonPath('data.telefono', '0998887766');

        expect($user->fresh()->nombre)->toBe('María José Vera');
    });

    it('ignores fields other than name and phone', function () {
        $user = User::factory()->secretaria()->create(['email' => 'yo@consultorio.test']);
        Sanctum::actingAs($user);

        $this->putJson('/api/me', [
            'nombre' => 'Yo',
            'telefono' => '0998887766',
            'rol' => 'admin',
            'email' => 'otro@consultorio.test',
            'activo' => false,
        ])->assertOk();

        $user->refresh();
        expect($user->rol)->toBe(UserRole::Secretaria)
            ->and($user->email)->toBe('yo@consultorio.test')
            ->and($user->activo)->toBeTrue();
    });

    it('returns 422 and keeps the data when name or phone are empty or invalid', function () {
        $user = User::factory()->create(['nombre' => 'Original', 'telefono' => '0991112233']);
        Sanctum::actingAs($user);

        $this->putJson('/api/me', ['nombre' => '  ', 'telefono' => '123'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nombre', 'telefono']);

        expect($user->fresh()->only('nombre', 'telefono'))->toBe(['nombre' => 'Original', 'telefono' => '0991112233']);
    });

    it('returns 401 without a token', function () {
        $this->putJson('/api/me')->assertUnauthorized();
    });
});
