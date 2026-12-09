<?php

use App\Models\Patient;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;

/**
 * Same table as Patient, with its own model events, so the simulated race stays isolated.
 */
class RacingPatient extends Patient
{
    protected $table = 'patients';

    protected $guarded = [];
}

it('retries with a free record number when a concurrent registration takes the number first', function () {
    $attempts = 0;
    RacingPatient::creating(function () use (&$attempts): void {
        if (++$attempts === 1) {
            throw new UniqueConstraintViolationException(
                'pgsql',
                'insert into "patients"',
                [],
                new Exception('duplicate key value violates unique constraint "patients_numero_historia_unique" (numero_historia)'),
            );
        }
    });

    $attributes = Arr::except(Patient::factory()->make()->attributesToArray(), ['id', 'numero_historia', 'created_at', 'updated_at', 'deleted_at']);
    $patient = RacingPatient::createWithNumeroHistoria($attributes);

    expect($attempts)->toBe(2)
        ->and($patient->numero_historia)->toStartWith('HC-')
        ->and(Patient::where('id', $patient->id)->exists())->toBeTrue();
});

it('does not retry a record number typed by hand', function () {
    Patient::factory()->create(['numero_historia' => 'HC-900000']);

    expect(fn () => Patient::createWithNumeroHistoria(Arr::except(
        Patient::factory()->make(['numero_historia' => 'HC-900000'])->attributesToArray(),
        ['id', 'created_at', 'updated_at', 'deleted_at'],
    )))->toThrow(QueryException::class);
});
