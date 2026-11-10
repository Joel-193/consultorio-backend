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

    it('filters users by search on name or email', function () {
        // Nombre fijo: el de la fábrica es aleatorio y podría contener «Pérez».
        $this->admin->update(['nombre' => 'Admin', 'email' => 'admin@consultorio.test']);
        User::factory()->create(['nombre' => 'Laura Pérez', 'email' => 'laura@consultorio.test']);
        User::factory()->create(['nombre' => 'Carlos Ruiz', 'email' => 'cperez@consultorio.test']);
        User::factory()->create(['nombre' => 'Otro', 'email' => 'otro@consultorio.test']);
        Sanctum::actingAs($this->admin);

        $response = $this->getJson('/api/users?search=laura')->assertOk();
        expect($response->json('data.*.nombre'))->toBe(['Laura Pérez']);

        $response = $this->getJson('/api/users?search=cperez')->assertOk();
        expect($response->json('data.*.nombre'))->toBe(['Carlos Ruiz']);
    });

    it('ignores accents in the search, in both directions', function () {
        $this->admin->update(['nombre' => 'Admin', 'email' => 'admin@consultorio.test']);
        User::factory()->create(['nombre' => 'Laura Pérez', 'email' => 'laura@consultorio.test']);
        User::factory()->create(['nombre' => 'Rosa Perez', 'email' => 'rosa@consultorio.test']);
        User::factory()->create(['nombre' => 'Otro', 'email' => 'otro@consultorio.test']);
        Sanctum::actingAs($this->admin);

        foreach (['perez', 'PÉREZ', 'pérez'] as $search) {
            $response = $this->getJson('/api/users?search='.urlencode($search).'&sort=nombre')->assertOk();
            expect($response->json('data.*.nombre'))->toBe(['Laura Pérez', 'Rosa Perez']);
        }
    });

    it('filters users by rol and activo', function () {
        User::factory()->medico()->create(['nombre' => 'Médico Activo']);
        User::factory()->medico()->create(['nombre' => 'Médico Inactivo', 'activo' => false]);
        User::factory()->secretaria()->create(['nombre' => 'Secretaria']);
        Sanctum::actingAs($this->admin);

        $response = $this->getJson('/api/users?rol=medico&activo=1')->assertOk();
        expect($response->json('data.*.nombre'))->toBe(['Médico Activo']);

        $response = $this->getJson('/api/users?activo=0')->assertOk();
        expect($response->json('data.*.nombre'))->toBe(['Médico Inactivo']);
    });

    it('sorts users by a column and respects per_page', function () {
        $this->admin->forceFill(['nombre' => 'Admin', 'created_at' => now()->subDays(3)])->save();
        User::factory()->create(['nombre' => 'Viejo', 'created_at' => now()->subDays(2)]);
        User::factory()->create(['nombre' => 'Nuevo', 'created_at' => now()->subDay()]);
        Sanctum::actingAs($this->admin);

        $response = $this->getJson('/api/users?sort=-created_at&per_page=2')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 3);
        expect($response->json('data.*.nombre'))->toBe(['Nuevo', 'Viejo']);
    });

    it('returns 422 for an unknown sort column or role filter', function () {
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/users?sort=password&rol=enfermera')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sort', 'rol']);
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
            'telefono' => '0991234567',
        ])
            ->assertCreated()
            ->assertJsonPath('data.telefono', '0991234567')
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
            ->assertJsonValidationErrors(['nombre', 'email', 'password', 'rol', 'telefono']);
    });

    it('requires a strong password only when PASSWORD_STRICT is enabled', function (bool $strict, string $password, bool $accepted) {
        config(['auth.password_strict' => $strict]);
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/users', [
            'nombre' => 'Nuevo Médico',
            'email' => 'nuevo@consultorio.test',
            'password' => $password,
            'rol' => 'medico',
            'telefono' => '0987654321',
        ]);

        $accepted ? $response->assertCreated() : $response->assertUnprocessable()->assertJsonValidationErrors(['password']);
    })->with([
        'relaxed accepts a simple password' => [false, 'secreta123', true],
        'relaxed still requires 8 characters' => [false, 'corta', false],
        'strict rejects a simple password' => [true, 'secreta123', false],
        'strict accepts a strong password' => [true, 'Secreta123!', true],
    ]);

    it('returns 422 for a phone that is not a 10-digit mobile starting with 09', function (string $telefono) {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/users', [
            'nombre' => 'Nuevo',
            'email' => 'nuevo@consultorio.test',
            'password' => 'secreta123',
            'rol' => 'secretaria',
            'telefono' => $telefono,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['telefono' => 'Ingrese un celular de 10 dígitos que empiece con 09.']);
    })->with(['corto' => '099123', 'fijo' => '022345678', 'letras' => '09912345ab', 'largo' => '09912345678']);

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

    it('revokes the tokens of a user when an admin resets their password', function () {
        $user = User::factory()->create();
        $user->createToken('spa');
        Sanctum::actingAs($this->admin);

        $this->patchJson("/api/users/{$user->id}", ['password' => 'nueva-clave'])->assertOk();

        expect(Hash::check('nueva-clave', $user->fresh()->password))->toBeTrue()
            ->and($user->tokens()->count())->toBe(0);
    });

    it('keeps the tokens when only the name changes', function () {
        $user = User::factory()->create();
        $user->createToken('spa');
        Sanctum::actingAs($this->admin);

        $this->patchJson("/api/users/{$user->id}", ['nombre' => 'Otro nombre'])->assertOk();

        expect($user->tokens()->count())->toBe(1);
    });

    it('returns 422 when an admin changes their own password without the current one', function () {
        Sanctum::actingAs($this->admin);

        $this->patchJson("/api/users/{$this->admin->id}", ['password' => 'nueva-clave'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password' => 'Cambie su propia contraseña desde «Mi perfil».']);
    });

    it('returns 422 when the name or phone is sent empty', function () {
        $user = User::factory()->create();
        Sanctum::actingAs($this->admin);

        $this->patchJson("/api/users/{$user->id}", ['nombre' => '', 'telefono' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nombre', 'telefono']);

        expect($user->fresh()->nombre)->toBe($user->nombre);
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
