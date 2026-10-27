<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\Ticket;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Auth;

/** In-system notifications for every logged-in role (bell + list page). */
class NotificationController extends Controller
{
    public function index()
    {
        $notifications = Notification::forUser(Auth::id())
            ->orderByDesc('created_at')
            ->paginate(20);

        // Page is already loaded with each item's is_read state, so unread
        // items still show highlighted this once.
        NotificationService::markAllRead(Auth::id());

        // Villagers get the Tailwind page (layouts/villager); staff keep the
        // admin/PIC sidebar version
        $view = Auth::user()->role === 'villager' ? 'notifications.villager' : 'notifications.index';

        return view($view, [
            'notifications' => $notifications,
            // Admin sidebar badge
            'openCount'     => Auth::user()->role === 'admin'
                ? Ticket::where('status', 'open')->count()
                : 0,
        ]);
    }

    public function markRead(Notification $notification)
    {
        if ($notification->user_id !== Auth::id()) {
            abort(403);
        }

        NotificationService::markRead($notification->id, Auth::id());

        // Links are stored relative by NotificationService — only follow
        // same-site paths (never "//host" or absolute URLs)
        $link = $notification->link;
        if ($link && str_starts_with($link, '/') && ! str_starts_with($link, '//')) {
            return redirect($link);
        }

        return redirect()->route('notifications.index');
    }

    public function markAllRead()
    {
        NotificationService::markAllRead(Auth::id());

        // Staff pages are Indonesian; villager pages follow the UI locale
        return back()->with('success', Auth::user()->role === 'villager' && app()->getLocale() === 'en'
            ? 'All notifications marked as read.'
            : 'Semua notifikasi ditandai sudah dibaca.');
    }

    public function getUnreadCount()
    {
        return response()->json([
            'count' => NotificationService::unreadCount(Auth::id()),
        ]);
    }
}
