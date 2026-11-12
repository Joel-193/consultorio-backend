<?php

namespace App\Models;

use Database\Factories\CashClosingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Snapshot of a day's cash closing. It is written only by the `sp_cerrar_caja` procedure
 * (see ReportFunctions::closeCash); the model reads it.
 */
#[Fillable([
    'fecha', 'cerrado_por', 'cerrado_en',
    'efectivo_cantidad', 'efectivo_total', 'transferencias_cantidad', 'transferencias_total',
    'pendientes_cantidad', 'pendientes_total', 'anulados_cantidad', 'total_cobrado',
])]
class CashClosing extends Model
{
    /** @use HasFactory<CashClosingFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'cerrado_en' => 'datetime',
            'efectivo_cantidad' => 'integer',
            'efectivo_total' => 'decimal:2',
            'transferencias_cantidad' => 'integer',
            'transferencias_total' => 'decimal:2',
            'pendientes_cantidad' => 'integer',
            'pendientes_total' => 'decimal:2',
            'anulados_cantidad' => 'integer',
            'total_cobrado' => 'decimal:2',
        ];
    }

    /**
     * Get the user who closed the till.
     *
     * @return BelongsTo<User, $this>
     */
    public function cerradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cerrado_por');
    }
}
