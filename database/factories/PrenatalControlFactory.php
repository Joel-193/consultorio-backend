<?php

namespace Database\Factories;

use App\Models\Pregnancy;
use App\Models\PrenatalControl;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<PrenatalControl>
 */
class PrenatalControlFactory extends Factory
{
    /**
     * First week of gestation in which the uterus is palpable above the pubis.
     */
    public const int PALPABLE_FROM_WEEK = 12;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pregnancy_id' => Pregnancy::factory(),
            'consultation_id' => null,
            'fecha' => now()->toDateString(),
            'peso' => fake()->randomFloat(2, 50, 90),
            'presion_sistolica' => fake()->numberBetween(100, 130),
            'presion_diastolica' => fake()->numberBetween(60, 85),
            'altura_uterina' => fn (array $attributes) => self::uterineHeight($attributes),
            'fcf' => fake()->numberBetween(120, 160),
            'movimientos_fetales' => true,
            'edema' => false,
            'observaciones' => null,
        ];
    }

    /**
     * Fundal height consistent with the gestational age: not palpable before
     * week 12 and about the weeks of gestation (± 2 cm) afterwards.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function uterineHeight(array $attributes): ?float
    {
        $weeks = Pregnancy::find($attributes['pregnancy_id'])?->weeksOn(Carbon::parse($attributes['fecha']));

        if ($weeks === null || $weeks < self::PALPABLE_FROM_WEEK) {
            return null;
        }

        return round(min(50, $weeks + fake()->randomFloat(1, -2, 2)), 1);
    }
}
