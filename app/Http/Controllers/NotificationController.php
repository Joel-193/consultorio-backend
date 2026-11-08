<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexNotificationRequest;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use App\Models\NotificationRecipient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Notifications of the current user: every query is scoped to its own recipient rows,
 * so another user's notification answers 404 as if it did not exist.
 */
class NotificationController extends Controller
{
    /**
     * List the user's notifications, newest first; `?no_leidas=1` keeps the unread ones.
     */
    public function index(IndexNotificationRequest $request): AnonymousResourceCollection
    {
        $notifications = Notification::with('creadoPor')
            ->receivedBy($request->user(), $request->boolean('no_leidas'))
            ->paginate($request->validated('per_page', 20))
            ->withQueryString();

        return NotificationResource::collection($notifications);
    }

    /**
     * Count the user's unread notifications, for the badge.
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $count = NotificationRecipient::where('user_id', $request->user()->id)->whereNull('leida_en')->count();

        return response()->json(['data' => ['no_leidas' => $count]]);
    }

    /**
     * Mark one of the user's notifications as read. Reading it again keeps the first date.
     */
    public function markAsRead(Request $request, int $notification): Response
    {
        $recipient = NotificationRecipient::where('notification_id', $notification)
            ->where('user_id', $request->user()->id)
            ->first();

        abort_if($recipient === null, 404, 'La notificación no existe.');

        if ($recipient->leida_en === null) {
            $recipient->update(['leida_en' => now()]);
        }

        return response()->noContent();
    }

    /**
     * Mark every unread notification of the user as read.
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $updated = NotificationRecipient::where('user_id', $request->user()->id)
            ->whereNull('leida_en')
            ->update(['leida_en' => now()]);

        return response()->json(['data' => ['actualizadas' => $updated]]);
    }
}
