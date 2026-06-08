<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function markAllRead(): RedirectResponse
    {
        $userId = Auth::id();
        if (!$userId) {
            return back();
        }

        AppNotification::query()
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return back();
    }

    public function markRead(int $id): RedirectResponse
    {
        $userId = Auth::id();
        if (!$userId) {
            return back();
        }

        $notification = AppNotification::query()
            ->where('user_id', $userId)
            ->findOrFail($id);

        if (!$notification->is_read) {
            $notification->update(['is_read' => true]);
        }

        if ($notification->url) {
            return redirect($notification->url);
        }

        return back();
    }
}

