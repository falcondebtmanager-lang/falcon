<?php

namespace App\Http\Controllers;

use App\Models\PortalNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()->portalNotifications()
            ->when($request->boolean('unread'), fn ($query) => $query->whereNull('read_at'))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('notifications.index', compact('notifications'));
    }

    public function read(Request $request, PortalNotification $notification)
    {
        abort_unless($notification->user_id === $request->user()->id, 403);
        $notification->markRead();

        return back();
    }

    public function readAll(Request $request)
    {
        $request->user()->portalNotifications()->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('status', 'All notifications marked as read.');
    }
}
