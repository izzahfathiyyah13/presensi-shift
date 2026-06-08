<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class InAppNotifier
{
    public function notifyUser(int $userId, string $title, string $message, ?string $url = null): void
    {
        if (!Schema::hasTable('app_notifications')) {
            return;
        }

        AppNotification::create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'url' => $url,
            'is_read' => false,
        ]);
    }

    public function notifyRole(string $role, string $title, string $message, ?string $url = null): void
    {
        $userIds = User::query()
            ->where('role', $role)
            ->pluck('id');

        foreach ($userIds as $userId) {
            $this->notifyUser((int) $userId, $title, $message, $url);
        }
    }
}
