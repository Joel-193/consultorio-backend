<?php

namespace App\Models;

use Database\Factories\PrenatalControlFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'pregnancy_id', 'consultation_id', 'fecha', 'peso', 'presion_sistolica',
    'presion_diastolica', 'altura_uterina', 'fcf', 'movimientos_fetales', 'edema', 'observaciones',
])]
class PrenatalControl extends Model
{
    /** @use HasFactory<PrenatalControlFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Calculate the gestational age in weeks from the pregnancy's FUM and the control date.
     */
    protected static function booted(): void
    {
        static::saving(function (PrenatalControl $control): void {
            if ($control->isDirty(['fecha', 'pregnancy_id'])) {
                $control->semanas_gestacion = intdiv((int) $control->pregnancy->fum->diffInDays($control->fecha), 7);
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
            'fecha' => 'date:Y-m-d',
            'semanas_gestacion' => 'integer',
            'peso' => 'decimal:2',
            'altura_uterina' => 'decimal:1',
            'movimientos_fetales' => 'boolean',
            'edema' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Pregnancy, $this>
     */
    public function pregnancy(): BelongsTo
    {
        return $this->belongsTo(Pregnancy::class);
    }

    /**
     * @return BelongsTo<Consultation, $this>
     */
    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }
}
