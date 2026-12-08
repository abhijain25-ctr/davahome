<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Get notifications for authenticated user / outlet context.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['unread_count' => 0, 'notifications' => []]);
        }

        $userOutletId = $user->outlet_id ?: 1;

        $query = Notification::where(function ($q) use ($user, $userOutletId) {
            $q->where('outlet_id', $userOutletId);
            if ($user->id) {
                $q->orWhere('user_id', $user->id);
            }
        })->latest();

        $unreadCount = (clone $query)->where('is_read', false)->count();
        $notifications = $query->limit(25)->get();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'unread_count' => $unreadCount,
                'notifications' => $notifications
            ]);
        }

        return view('modules.notifications.index', compact('notifications', 'unreadCount'));
    }

    /**
     * Mark a specific notification as read and redirect to cash management.
     */
    public function markAsRead(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user) {
            abort(401);
        }

        $notification = Notification::findOrFail($id);
        $userOutletId = $user->outlet_id ?: 1;

        // Enforce Outlet & User Authorization Security
        if (!$user->isAdmin() && (int)$notification->outlet_id !== (int)$userOutletId && (int)$notification->user_id !== (int)$user->id) {
            abort(403, 'Unauthorized access to notification.');
        }

        $notification->is_read = true;
        $notification->read_at = now();
        $notification->save();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['status' => 'success']);
        }

        return redirect()->route('pharmacist.cash.index')->with('info', $notification->title . ": " . $notification->message);
    }

    /**
     * Mark all notifications for current outlet as read.
     */
    public function markAllRead(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            abort(401);
        }

        $userOutletId = $user->outlet_id ?: 1;

        Notification::where(function ($q) use ($user, $userOutletId) {
            $q->where('outlet_id', $userOutletId);
            if ($user->id) {
                $q->orWhere('user_id', $user->id);
            }
        })->where('is_read', false)->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['status' => 'success']);
        }

        return back()->with('success', 'All notifications marked as read.');
    }
}
