<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Database\Factories\ConsultationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'patient_id', 'appointment_id', 'medico_id', 'fecha', 'motivo', 'examen_fisico',
    'diagnostico', 'cie10', 'tratamiento', 'indicaciones',
])]
class Consultation extends Model
{
    /** @use HasFactory<ConsultationFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'date:Y-m-d',
        ];
    }

    /**
     * Get the patient, even if it was soft deleted, so its consultations keep showing who was attended.
     *
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Appointment, $this>
     */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    /**
     * Get the physician who attended the consultation.
     *
     * @return BelongsTo<User, $this>
     */
    public function medico(): BelongsTo
    {
        return $this->belongsTo(User::class, 'medico_id');
    }

    /**
     * @return HasOne<PrenatalControl, $this>
     */
    public function prenatalControl(): HasOne
    {
        return $this->hasOne(PrenatalControl::class);
    }

    /**
     * Payment state the physician sees: `pagado` if any payment is paid, `pendiente` if a
     * transfer awaits confirmation, otherwise `sin_pago` (voided payments do not count).
     * Expects the `payments` relation to be loaded.
     */
    public function paymentStatus(): string
    {
        return match (true) {
            $this->payments->contains('estado', PaymentStatus::Pagado) => PaymentStatus::Pagado->value,
            $this->payments->contains('estado', PaymentStatus::Pendiente) => PaymentStatus::Pendiente->value,
            default => 'sin_pago',
        };
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
