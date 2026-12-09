<?php

namespace App\Models;

use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'user_id', 'accion', 'auditable_type', 'auditable_id',
    'valores_anteriores', 'valores_nuevos', 'ip', 'user_agent',
])]
class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use HasFactory;

    /** Models whose changes and reads are audited (morph class names). */
    public const AUDITABLE_TYPES = [
        Patient::class,
        MedicalHistory::class,
        Consultation::class,
        Pregnancy::class,
        PrenatalControl::class,
        User::class,
    ];

    /** Fields whose names are recorded but never their values (credentials and photos). */
    public const CAMPOS_OCULTOS = ['password', 'remember_token', 'foto'];

    /**
     * Audit entries are immutable, so they only record their creation time.
     */
    public const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valores_anteriores' => 'array',
            'valores_nuevos' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Record an access (login, logout, reading clinical data). The user is the
     * authenticated one, or the auditable user when logging in; `$datos` holds
     * extra facts such as the email of a failed login (never a password).
     *
     * @param  array<string, mixed>  $datos
     */
    public static function record(string $accion, ?Model $auditable, Request $request, array $datos = []): static
    {
        $userId = $request->user()?->id ?? ($auditable instanceof User ? $auditable->id : null);

        return static::create([
            'user_id' => $userId,
            'accion' => $accion,
            'auditable_type' => $auditable?->getMorphClass(),
            'auditable_id' => $auditable?->getKey(),
            'valores_nuevos' => $datos ?: null,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }

    /**
     * Save the model's pending changes and record them in one transaction:
     * who made them, when, and the previous and new value of each changed
     * field (serialized with the model's casts). An existing model without
     * changes is neither saved nor recorded.
     */
    public static function saveAudited(Model $model, Request $request): void
    {
        if ($model->exists && ! $model->isDirty()) {
            return;
        }

        $changedFields = array_flip(array_keys($model->getDirty()));
        $isNew = ! $model->exists;
        $previousValues = $isNew ? null : static::valuesWithoutSecrets(
            $model->newInstance([], true)->setRawAttributes($model->getRawOriginal(), true)->attributesToArray(),
            $changedFields,
        );

        DB::transaction(function () use ($model, $request, $changedFields, $isNew, $previousValues): void {
            $model->save();

            static::create([
                'user_id' => $request->user()?->id,
                'accion' => $isNew ? 'crear' : 'actualizar',
                'auditable_type' => $model->getMorphClass(),
                'auditable_id' => $model->getKey(),
                'valores_anteriores' => $previousValues,
                'valores_nuevos' => static::valuesWithoutSecrets($model->attributesToArray(), $changedFields),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });
    }

    /**
     * Keep the values of the changed fields, except the secret ones: their names
     * stay in the entry with a null value.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<string, int>  $changedFields
     * @return array<string, mixed>
     */
    private static function valuesWithoutSecrets(array $attributes, array $changedFields): array
    {
        $values = [];

        foreach (array_keys($changedFields) as $field) {
            $values[$field] = in_array($field, self::CAMPOS_OCULTOS, true) ? null : ($attributes[$field] ?? null);
        }

        return $values;
    }
}
