<?php

use App\Enums\NotificationType;
use App\Models\Notification;
use App\Models\NotificationRecipient;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;

function notificationCreatedDaysAgo(int $days, User $author, User $recipient): Notification
{
    $notification = Notification::create([
        'tipo' => NotificationType::BloqueoCreado,
        'titulo' => 'Bloqueo creado',
        'mensaje' => 'Hay citas por reprogramar.',
        'creado_por' => $author->id,
        'datos' => ['fecha' => '2026-11-10', 'citas' => []],
    ]);
    $notification->forceFill(['created_at' => now()->subDays($days)])->save();
    $notification->recipients()->create(['user_id' => $recipient->id]);

    return $notification;
}

it('deletes only the notifications older than the retention period, with their recipients', function () {
    $author = User::factory()->medico()->create();
    $recipient = User::factory()->secretaria()->create();
    $old = notificationCreatedDaysAgo(Notification::RETENTION_DAYS + 1, $author, $recipient);
    $recent = notificationCreatedDaysAgo(Notification::RETENTION_DAYS - 1, $author, $recipient);

    $this->artisan('model:prune', ['--model' => [Notification::class]])->assertSuccessful();

    expect(Notification::pluck('id')->all())->toBe([$recent->id])
        ->and(NotificationRecipient::where('notification_id', $old->id)->exists())->toBeFalse()
        ->and(NotificationRecipient::where('notification_id', $recent->id)->exists())->toBeTrue();
});

it('schedules the pruning daily', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains($event->command, 'model:prune') && str_contains($event->command, 'Notification'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 0 * * *');
});
