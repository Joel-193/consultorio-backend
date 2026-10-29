<?php

namespace Database\Factories;

use App\Enums\MaritalStatus;
use App\Models\Patient;
use App\Rules\CedulaEcuatoriana;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Patient>
 */
class PatientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cedula' => $this->cedulaValida(),
            'nombres' => fake()->firstNameFemale().' '.fake()->firstNameFemale(),
            'apellidos' => fake()->lastName().' '.fake()->lastName(),
            'fecha_nacimiento' => fake()->dateTimeBetween('-50 years', '-15 years')->format('Y-m-d'),
            'telefono' => fake()->numerify('09########'),
            'email' => fake()->optional()->safeEmail(),
            'direccion' => fake()->optional()->streetAddress(),
            'ocupacion' => fake()->optional()->jobTitle(),
            'estado_civil' => fake()->randomElement(MaritalStatus::cases()),
        ];
    }

    /**
     * Generate a fictitious Ecuadorian national ID with a valid check digit (modulo 10).
     */
    private function cedulaValida(): string
    {
        do {
            $digits = sprintf('%02d', fake()->numberBetween(1, 24))
                .fake()->numberBetween(0, 5)
                .fake()->numerify('######');

            $cedula = $digits.CedulaEcuatoriana::checkDigit($digits);
        } while (Patient::withTrashed()->where('cedula', $cedula)->exists());

        return $cedula;
    }
}
