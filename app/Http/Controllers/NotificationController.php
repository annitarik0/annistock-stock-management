<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function markAsRead(Notification $notification)
    {
        $notification->update(['is_read' => true]);

        // Only follow plain paths on this site: no scheme, no host, no "//" or
        // "/\" tricks, no control characters.
        $link = (string) $notification->link;
        if (preg_match('#^/(?![/\\\\])[A-Za-z0-9/_\-.~%?=&]*$#', $link)) {
            return redirect($link);
        }

        return redirect()->route('dashboard');
    }

    public function getUnreadCount()
    {
        return response()->json(['count' => Notification::where('is_read', false)->count()]);
    }

    public function markAllAsRead(Request $request)
    {
        Notification::where('is_read', false)->update(['is_read' => true]);

        return $request->expectsJson()
            ? response()->json(['success' => true])
            : back()->with('success', 'All notifications marked as read.');
    }
}
