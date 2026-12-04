<?php

namespace App\Http\Controllers;

use App\Models\Notification;

class NotificationController extends Controller
{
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
    public function markAsRead(Notification $notification)
    {
        abort_unless($notification->user_id === auth()->id(), 403);

        $notification->update(['is_read' => true]);

        return redirect(self::localPath($notification->url) ?? route('notifications.index'));
    }

    public function markAllAsRead()
    {
        auth()->user()->notifications()->where('is_read', false)->update(['is_read' => true]);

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
