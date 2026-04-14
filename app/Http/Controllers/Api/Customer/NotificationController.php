<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Jobs\SendNotificationJob;
use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(50, max(5, (int) $request->get('per_page', 15)));
        $paginator = UserNotification::query()
            ->where('user_id', $request->user()->id)
            ->where(function ($q) {
                $q->where('is_active', true)->orWhereNull('is_active');
            })
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $data = collect($paginator->items())->map(fn (UserNotification $n) => [
            'id' => $n->id,
            'type' => $n->type,
            'title' => $n->title,
            'body' => $n->body,
            'read' => (bool) $n->is_read,
            'created_at' => $n->created_at?->toIso8601String(),
        ])->values();

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $data,
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function markAsRead(Request $request, int|string $id): JsonResponse
    {
        $n = UserNotification::query()
            ->where('user_id', $request->user()->id)
            ->where('id', (string) $id)
            ->where(function ($q) {
                $q->where('is_active', true)->orWhereNull('is_active');
            })
            ->firstOrFail();

        $n->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read',
            'data' => ['id' => $n->id],
        ]);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        UserNotification::query()
            ->where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->where(function ($q) {
                $q->where('is_active', true)->orWhereNull('is_active');
            })
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read',
        ]);
    }

    public function destroy(Request $request, int|string $id): JsonResponse
    {
        $n = UserNotification::query()
            ->where('user_id', $request->user()->id)
            ->where('id', (string) $id)
            ->where(function ($q) {
                $q->where('is_active', true)->orWhereNull('is_active');
            })
            ->firstOrFail();

        $n->update(['is_active' => false]);

        return response()->json([
            'success' => true,
            'message' => 'Notification hidden',
            'data' => ['id' => $n->id],
        ]);
    }

    /**
     * Create an in-app notification (database channel). Dispatched synchronously via SendNotificationJob.
     */
    public static function notifyUser(int $userId, string $type, string $title, string $body, ?array $payload = null): void
    {
        SendNotificationJob::dispatch($userId, $type, $title, $body, $payload);
    }
}
