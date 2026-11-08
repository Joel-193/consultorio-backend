<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Services\AgendaService;
use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['patient_id', 'registrado_por', 'fecha', 'hora', 'motivo', 'estado', 'observaciones'])]
class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use HasFactory;

    /**
     * Mirrors the database defaults so new instances report them before being refreshed.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'estado' => 'programada',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'date:Y-m-d',
            'estado' => AppointmentStatus::class,
        ];
    }

    /**
     * Get the patient, even if it was soft deleted, so past appointments keep showing who attended.
     *
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    /**
     * Get the user who scheduled the appointment.
     *
     * @return BelongsTo<User, $this>
     */
    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    /**
     * @return HasOne<Consultation, $this>
     */
    public function consultation(): HasOne
    {
        return $this->hasOne(Consultation::class);
    }

    /**
     * Get the start time in minutes since midnight.
     */
    public function startMinutes(): int
    {
        return AgendaService::toMinutes($this->hora);
    }

    /**
     * Get the end time in minutes since midnight.
     */
    public function endMinutes(): int
    {
        return $this->startMinutes() + config('consultorio.duracion_cita');
    }

    /**
     * Filter scheduled appointments that have not finished yet: future days,
     * plus today's appointments whose end time is still ahead (or in progress).
     *
     * @param  Builder<Appointment>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $now = now();
        $earliestStart = $now->copy()->subMinutes(config('consultorio.duracion_cita'));

        $query->where('estado', AppointmentStatus::Programada)
            ->where(function (Builder $query) use ($now, $earliestStart): void {
                $query->whereDate('fecha', '>', $now->toDateString())
                    ->orWhere(function (Builder $query) use ($now, $earliestStart): void {
                        $query->whereDate('fecha', $now->toDateString())
                            ->where('hora', '>', $earliestStart->isSameDay($now) ? $earliestStart->format('H:i:s') : '00:00:00');
                    });
            });
    }
}
