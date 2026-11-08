<?php

namespace App\Models;

use App\Enums\NotificationType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A schedule change that left appointments to reschedule. `datos` keeps a snapshot of
 * those appointments (`citas`: id, fecha, hora, paciente) and the first affected date (`fecha`).
 *
 * Notifications older than RETENTION_DAYS are pruned daily (`model:prune`), with their recipients,
 * so the patient names in `datos` are not kept longer than needed (LOPDP).
 *
 * @property array{fecha: string, citas: list<array{id: int, fecha: string, hora: string, paciente: string}>} $datos
 */
#[Fillable(['tipo', 'titulo', 'mensaje', 'creado_por', 'datos'])]
class Notification extends Model
{
    use MassPrunable;

    public const RETENTION_DAYS = 90;

    /**
     * Get the notifications that are old enough to be deleted.
     *
     * @return Builder<Notification>
     */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(self::RETENTION_DAYS));
    }

    /**
     * Get the attributes that should be cast. `leida_en` comes from the recipient row
     * when the query uses the `receivedBy` scope.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => NotificationType::class,
            'datos' => 'array',
            'leida_en' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    /**
     * @return HasMany<NotificationRecipient, $this>
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(NotificationRecipient::class);
    }

    /**
     * Keep only the notifications the user received, newest first, with the user's `leida_en`.
     *
     * @param  Builder<Notification>  $query
     */
    #[Scope]
    protected function receivedBy(Builder $query, User $user, bool $unreadOnly = false): void
    {
        $query->join('notification_recipients', 'notification_recipients.notification_id', '=', 'notifications.id')
            ->where('notification_recipients.user_id', $user->id)
            ->when($unreadOnly, fn (Builder $query) => $query->whereNull('notification_recipients.leida_en'))
            ->select('notifications.*', 'notification_recipients.leida_en')
            ->orderByDesc('notifications.created_at')
            ->orderByDesc('notifications.id');
    }
}
