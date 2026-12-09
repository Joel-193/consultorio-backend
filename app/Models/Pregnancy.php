<?php

namespace App\Models;

use App\Enums\PregnancyClosureReason;
use App\Enums\PregnancyRisk;
use App\Enums\PregnancyStatus;
use App\Services\AgendaService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\PregnancyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['patient_id', 'fum', 'estado', 'motivo_cierre', 'fecha_cierre', 'observaciones_cierre', 'riesgo', 'observaciones'])]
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
     * Weeks since the FUM after which an ongoing pregnancy without an outcome is probably
     * abandoned: the physician is notified once (`pregnancies:notify-without-closure`).
     * ⚠ Clinical threshold to confirm with the physician.
     */
    public const int SEMANAS_SIN_CIERRE = 44;

    /**
     * Weeks after its FUM that a finished pregnancy without a closing date occupies when
     * checking that two pregnancies of the same patient do not overlap.
     * ⚠ Clinical threshold to confirm with the physician.
     */
    public const int SEMANAS_MARGEN_SIN_CIERRE = 4;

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
     * Last date the pregnancy occupies: its closing date, FUM + SEMANAS_MARGEN_SIN_CIERRE for a
     * finished one without it, or null (open) while it is ongoing.
     */
    public static function endDateFor(CarbonInterface|string $fum, PregnancyStatus $estado, CarbonInterface|string|null $fechaCierre): ?CarbonImmutable
    {
        return match (true) {
            $fechaCierre !== null => CarbonImmutable::parse($fechaCierre),
            $estado === PregnancyStatus::EnCurso => null,
            default => CarbonImmutable::parse($fum)->addWeeks(self::SEMANAS_MARGEN_SIN_CIERRE),
        };
    }

    /**
     * Another pregnancy of the patient whose dates overlap with the given ones, if any.
     */
    public static function firstOverlapping(int $patientId, CarbonInterface|string $fum, ?CarbonInterface $end, ?int $exceptId = null): ?self
    {
        $fum = CarbonImmutable::parse($fum);

        return self::where('patient_id', $patientId)
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->when($end, fn ($query) => $query->where('fum', '<=', $end->toDateString()))
            ->orderBy('fum')
            ->get()
            ->first(function (self $other) use ($fum): bool {
                $otherEnd = self::endDateFor($other->fum, $other->estado, $other->fecha_cierre);

                return $otherEnd === null || $fum->lte($otherEnd);
            });
    }

    /**
     * Explain how a pregnancy with the given FUM overlaps with this one, for the 422 messages.
     */
    public function overlapMessage(CarbonInterface|string $fum): string
    {
        $end = self::endDateFor($this->fum, $this->estado, $this->fecha_cierre);
        $detalle = match (true) {
            $this->estado === PregnancyStatus::EnCurso => 'en curso',
            $this->fecha_cierre !== null => 'cerrado el '.AgendaService::formatDate($this->fecha_cierre),
            default => 'sin fecha de cierre; se toman '.self::SEMANAS_MARGEN_SIN_CIERRE.' semanas desde su FUM',
        };
        $mensaje = 'Las fechas se cruzan con otro embarazo de la paciente (FUM '.AgendaService::formatDate($this->fum).", {$detalle}).";

        return match (true) {
            $this->fum->gt(CarbonImmutable::parse($fum)) => $mensaje.' Este embarazo debe terminar antes del '.AgendaService::formatDate($this->fum).'.',
            $end === null => $mensaje.' Cierre primero el embarazo en curso indicando el motivo: '.PregnancyClosureReason::OPCIONES.'.',
            default => $mensaje.' La FUM debe ser posterior al '.AgendaService::formatDate($end).'.',
        };
    }

    /**
     * Whether the pregnancy is ongoing for longer than SEMANAS_SIN_CIERRE weeks without an outcome.
     */
    public function isProbablyAbandoned(): bool
    {
        return $this->estado === PregnancyStatus::EnCurso && $this->fum->lt(today()->subWeeks(self::SEMANAS_SIN_CIERRE));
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
            'motivo_cierre' => PregnancyClosureReason::class,
            'fecha_cierre' => 'date:Y-m-d',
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
