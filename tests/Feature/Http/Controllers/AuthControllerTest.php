<?php

use App\Models\User;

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
