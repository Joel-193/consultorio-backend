<?php

namespace App\Models;

use App\Enums\MaritalStatus;
use Database\Factories\PatientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'numero_historia', 'cedula', 'nombres', 'apellidos', 'fecha_nacimiento',
    'telefono', 'email', 'direccion', 'ocupacion', 'estado_civil',
])]
class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date:Y-m-d',
            'estado_civil' => MaritalStatus::class,
        ];
    }

    /**
     * Assign the next clinical record number when none was provided.
     */
    protected static function booted(): void
    {
        static::creating(function (Patient $patient): void {
            $patient->numero_historia ??= self::nextNumeroHistoria();
        });
    }

    /**
     * Generate the next free clinical record number (HC-000001, HC-000002, ...).
     * Numbers may also be typed in manually to keep the clinic's paper records.
     */
    public static function nextNumeroHistoria(): string
    {
        $sequence = (int) self::withTrashed()->max('id');

        do {
            $numero = sprintf('HC-%06d', ++$sequence);
        } while (self::withTrashed()->where('numero_historia', $numero)->exists());

        return $numero;
    }

    /**
     * Filter patients whose names, cédula or clinical record number match every
     * word of the search term (case-insensitive).
     *
     * @param  Builder<Patient>  $query
     */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        foreach (preg_split('/\s+/', trim($term), flags: PREG_SPLIT_NO_EMPTY) as $word) {
            $pattern = '%'.addcslashes($word, '%_\\').'%';

            $query->where(function (Builder $query) use ($pattern): void {
                $query->whereLike('nombres', $pattern)
                    ->orWhereLike('apellidos', $pattern)
                    ->orWhereLike('cedula', $pattern)
                    ->orWhereLike('numero_historia', $pattern);
            });
        }
    }

    /**
     * Get the patient's age in completed years.
     */
    public function edad(): ?int
    {
        return $this->fecha_nacimiento?->age;
    }

    /**
     * @return HasOne<MedicalHistory, $this>
     */
    public function medicalHistory(): HasOne
    {
        return $this->hasOne(MedicalHistory::class);
    }

    /**
     * @return HasMany<Appointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * @return HasMany<Consultation, $this>
     */
    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class);
    }

    /**
     * @return HasMany<Pregnancy, $this>
     */
    public function pregnancies(): HasMany
    {
        return $this->hasMany(Pregnancy::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
