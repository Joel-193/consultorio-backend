<?php

namespace App\Models;

use Database\Factories\MedicalHistoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'patient_id', 'menarquia', 'ciclos', 'gestas', 'partos', 'abortos', 'cesareas',
    'fum', 'metodo_anticonceptivo', 'ultimo_pap', 'alergias',
    'antecedentes_patologicos', 'antecedentes_familiares',
])]
class MedicalHistory extends Model
{
    /** @use HasFactory<MedicalHistoryFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Mirrors the database defaults so an empty history reports zero pregnancies.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'gestas' => 0,
        'partos' => 0,
        'abortos' => 0,
        'cesareas' => 0,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'menarquia' => 'integer',
            'gestas' => 'integer',
            'partos' => 'integer',
            'abortos' => 'integer',
            'cesareas' => 'integer',
            'fum' => 'date:Y-m-d',
            'ultimo_pap' => 'date:Y-m-d',
        ];
    }

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}
