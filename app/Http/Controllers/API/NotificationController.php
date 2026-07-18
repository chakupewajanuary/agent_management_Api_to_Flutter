<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Get logged user notifications
     */
    public function index()
    {
        $notifications = Notification::where(
                'user_id',
                Auth::id()
            )
            ->where('is_deleted', false)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'count' => $notifications->count(),
            'data' => $notifications
        ]);
    }

    /**
     * Get unread notification count
     */
    public function unreadCount()
    {
        $count = Notification::where(
                'user_id',
                Auth::id()
            )
            ->where('is_deleted', false)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'success' => true,
            'count' => $count
        ]);
    }

    /**
     * Mark single notification as read
     */
    public function markAsRead($id)
    {
        $notification = Notification::where(
                'user_id',
                Auth::id()
            )
            ->find($id);

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found'
            ],404);
        }

        $notification->update([
            'is_read' => true
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read'
        ]);
    }

    /**
     * Mark all notifications as read
     */
    public function markAllAsRead()
    {
        Notification::where(
                'user_id',
                Auth::id()
            )
            ->update([
                'is_read' => true
            ]);

        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read'
        ]);
    }

    /**
     * Delete notification
     */
    public function destroy($id)
    {
        $notification = Notification::where(
                'user_id',
                Auth::id()
            )
            ->find($id);

        if (!$notification) {
            return response()->json([
                'success'=>false,
                'message'=>'Notification not found'
            ],404);
        }

        $notification->update([
            'is_deleted'=>true
        ]);

        return response()->json([
            'success'=>true,
            'message'=>'Notification deleted'
        ]);
    }
}