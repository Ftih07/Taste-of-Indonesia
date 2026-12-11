<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * The newest notifications for the slide-over panel (resources/js/notifications.js).
     */
    public function latest(): JsonResponse
    {
        $user = auth()->user();

        return response()->json([
            'unread' => $user->notifications()->where('is_read', false)->count(),
            'items' => $user->notifications()->latest()->limit(15)->get()->map(fn (Notification $notification) => [
                'id' => $notification->id,
                'title' => $notification->title,
                'message' => $notification->message,
                'read' => (bool) $notification->is_read,
                'time' => $notification->created_at?->diffForHumans(),
                'url' => self::localPath($notification->url),
            ]),
        ]);
    }

    public function index()
    {
        $notifications = auth()->user()->notifications()->latest()->paginate(20);

        return view('notifications.index', [
            'notifications' => $notifications,
            'unread' => auth()->user()->notifications()->where('is_read', false)->count(),
        ]);
    }

    /**
     * Marks the notification as read and opens its link.
     */
    public function markAsRead(Request $request, Notification $notification)
    {
        abort_unless($notification->user_id === auth()->id(), 403);

        $notification->update(['is_read' => true]);

        $url = self::localPath($notification->url);

        if ($request->wantsJson()) {
            return response()->json(['url' => $url]);
        }

        return redirect($url ?? route('notifications.index'));
    }

    public function markAllAsRead(Request $request)
    {
        auth()->user()->notifications()->where('is_read', false)->update(['is_read' => true]);

        if ($request->wantsJson()) {
            return response()->json(['unread' => 0]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }

    public function destroy(Notification $notification)
    {
        abort_unless($notification->user_id === auth()->id(), 403);

        $notification->delete();

        return back()->with('success', 'Notification deleted.');
    }

    /**
     * Stored URLs are absolute and carry whatever host generated them
     * (e.g. http://127.0.0.1:8000/orders). Keep only the path and query so
     * links survive a domain change and never leave the site.
     */
    private static function localPath(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        $parts = parse_url($url);
        $path = '/'.ltrim($parts['path'] ?? '', '/');

        return isset($parts['query']) ? $path.'?'.$parts['query'] : $path;
    }
}
