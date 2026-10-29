<?php

namespace App\Models;

use App\Enums\PregnancyRisk;
use App\Enums\PregnancyStatus;
use Database\Factories\PregnancyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['patient_id', 'fum', 'estado', 'riesgo', 'observaciones'])]
class Pregnancy extends Model
{
    /** @use HasFactory<PregnancyFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Mirrors the database defaults so new instances report them before being refreshed.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'estado' => 'en_curso',
        'riesgo' => 'bajo',
    ];

    /**
     * Days from the last menstrual period to the due date (Naegele's rule).
     */
    public const int DIAS_GESTACION = 280;

    /**
     * Calculate the due date (FPP) whenever the last menstrual period (FUM) changes.
     */
    protected static function booted(): void
    {
        static::saving(function (Pregnancy $pregnancy): void {
            if ($pregnancy->isDirty('fum')) {
                $pregnancy->fpp = $pregnancy->fum->copy()->addDays(self::DIAS_GESTACION);
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fum' => 'date:Y-m-d',
            'fpp' => 'date:Y-m-d',
            'estado' => PregnancyStatus::class,
            'riesgo' => PregnancyRisk::class,
        ];
    }

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * @return HasMany<PrenatalControl, $this>
     */
    public function prenatalControls(): HasMany
    {
        return $this->hasMany(PrenatalControl::class);
    }
}
