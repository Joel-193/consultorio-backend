<?php

namespace App\Models;

use App\Enums\PregnancyRisk;
use App\Enums\PregnancyStatus;
use Carbon\CarbonInterface;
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
     * Longest plausible pregnancy, in completed weeks, for an ongoing pregnancy or a prenatal control.
     */
    public const int MAX_SEMANAS_GESTACION = 45;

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
     * Completed weeks of gestation on the given date (today by default).
     */
    public function weeksOn(?CarbonInterface $date = null): int
    {
        return intdiv((int) $this->fum->diffInDays($date ?? today()), 7);
    }

    /**
     * Recalculate the gestational age of every prenatal control after the FUM changes.
     */
    public function recalculateControlWeeks(): void
    {
        $this->prenatalControls()->get()->each(
            fn (PrenatalControl $control) => $control->forceFill(['semanas_gestacion' => $this->weeksOn($control->fecha)])->saveQuietly(),
        );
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
     * Get the patient, even if it was soft deleted, so the clinical record keeps showing whose it is.
     *
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    /**
     * @return HasMany<PrenatalControl, $this>
     */
    public function prenatalControls(): HasMany
    {
        return $this->hasMany(PrenatalControl::class);
    }
}
