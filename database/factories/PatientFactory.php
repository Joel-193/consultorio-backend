<?php

namespace Database\Factories;

use App\Models\Patient;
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
            'numero_historia' => fake()->unique()->numerify('HC-######'),
            'cedula' => $this->cedulaValida(),
            'nombres' => fake()->firstNameFemale().' '.fake()->firstNameFemale(),
            'apellidos' => fake()->lastName().' '.fake()->lastName(),
            'fecha_nacimiento' => fake()->dateTimeBetween('-50 years', '-15 years')->format('Y-m-d'),
            'telefono' => fake()->numerify('09########'),
            'email' => fake()->optional()->safeEmail(),
            'direccion' => fake()->optional()->streetAddress(),
            'ocupacion' => fake()->optional()->jobTitle(),
            'estado_civil' => fake()->randomElement(['soltera', 'casada', 'union_libre', 'divorciada', 'viuda']),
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

            $sum = 0;
            foreach (str_split($digits) as $index => $digit) {
                $product = (int) $digit * ($index % 2 === 0 ? 2 : 1);
                $sum += $product > 9 ? $product - 9 : $product;
            }

            $cedula = $digits.((10 - $sum % 10) % 10);
        } while (Patient::withTrashed()->where('cedula', $cedula)->exists());

        return $cedula;
    }
}
