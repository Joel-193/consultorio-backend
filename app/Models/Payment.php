<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * A payment of a patient for a service (RF19–RF21), in cash or by bank transfer. Each one
 * gets a correlative receipt number that is never reused; payments are voided, never deleted.
 */
#[Fillable([
    'numero_recibo', 'patient_id', 'service_id', 'consultation_id', 'registrado_por',
    'monto', 'metodo_pago', 'referencia', 'banco', 'estado', 'fecha_pago', 'observaciones',
    'confirmado_por', 'confirmado_en', 'anulado_por', 'anulado_en', 'motivo_anulacion',
])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    /**
     * Mirrors the database defaults so new instances report them before being refreshed.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'estado' => 'pagado',
        'metodo_pago' => 'efectivo',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'numero_recibo' => 'integer',
            'monto' => 'decimal:2',
            'metodo_pago' => PaymentMethod::class,
            'estado' => PaymentStatus::class,
            'fecha_pago' => 'datetime',
            'confirmado_en' => 'datetime',
            'anulado_en' => 'datetime',
        ];
    }

    /**
     * Register a payment with the next receipt number. The table lock (reads still go
     * through) makes concurrent registrations wait, so two payments never share a number.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function register(array $attributes): self
    {
        return DB::transaction(function () use ($attributes): self {
            DB::statement('LOCK TABLE payments IN SHARE ROW EXCLUSIVE MODE');

            return self::create([...$attributes, 'numero_recibo' => self::nextReceiptNumber()]);
        });
    }

    /**
     * Next correlative receipt number: voided payments keep theirs, so numbers are never reused.
     */
    public static function nextReceiptNumber(): int
    {
        return (int) self::max('numero_recibo') + 1;
    }

    /**
     * Receipt number padded to six digits, as printed (000123).
     */
    public function formattedReceiptNumber(): string
    {
        return str_pad((string) $this->numero_recibo, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Mark a pending transfer as paid once the money arrived.
     */
    public function confirm(User $user): void
    {
        $this->update([
            'estado' => PaymentStatus::Pagado,
            'confirmado_por' => $user->id,
            'confirmado_en' => now(),
        ]);
    }

    /**
     * Void the payment, keeping its receipt number and who voided it, when and why.
     */
    public function void(User $user, string $reason): void
    {
        $this->update([
            'estado' => PaymentStatus::Anulado,
            'anulado_por' => $user->id,
            'anulado_en' => now(),
            'motivo_anulacion' => $reason,
        ]);
    }

    /**
     * Get the patient, even if it was soft deleted, so the payment keeps showing who paid.
     *
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return BelongsTo<Consultation, $this>
     */
    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }

    /**
     * Get the user who registered the payment.
     *
     * @return BelongsTo<User, $this>
     */
    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    /**
     * Get the user who confirmed the transfer.
     *
     * @return BelongsTo<User, $this>
     */
    public function confirmadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmado_por');
    }

    /**
     * Get the user who voided the payment.
     *
     * @return BelongsTo<User, $this>
     */
    public function anuladoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'anulado_por');
    }
}
