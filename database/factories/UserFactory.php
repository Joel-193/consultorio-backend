<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'telefono' => '09'.fake()->numerify('########'),
            'password' => static::$password ??= Hash::make('password'),
            'rol' => UserRole::Secretaria,
            'activo' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => ['rol' => UserRole::Admin]);
    }

    public function medico(): static
    {
        return $this->state(fn (array $attributes) => ['rol' => UserRole::Medico]);
    }

    public function secretaria(): static
    {
        return $this->state(fn (array $attributes) => ['rol' => UserRole::Secretaria]);
    }

    public function inactivo(): static
    {
        return $this->state(fn (array $attributes) => ['activo' => false]);
    }
}
