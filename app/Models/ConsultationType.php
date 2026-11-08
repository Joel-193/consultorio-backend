<?php

namespace App\Models;

use Database\Factories\ConsultationTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A kind of consultation chosen when booking an appointment (control, counseling, first
 * visit...). Its suggested duration pre-fills the appointment's end time. Types already
 * used are deactivated instead of deleted.
 */
#[Fillable(['nombre', 'duracion_minutos', 'activo'])]
class ConsultationType extends Model
{
    /** @use HasFactory<ConsultationTypeFactory> */
    use HasFactory;

    /**
     * Mirrors the database default so new instances report it before being refreshed.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'activo' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duracion_minutos' => 'integer',
            'activo' => 'boolean',
        ];
    }

    /**
     * Filter the types that can be chosen for new appointments.
     *
     * @param  Builder<ConsultationType>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('activo', true);
    }
}
