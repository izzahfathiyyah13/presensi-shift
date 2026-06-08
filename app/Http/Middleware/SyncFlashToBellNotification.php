<?php

namespace App\Http\Middleware;

use App\Models\AppNotification;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class SyncFlashToBellNotification
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!$request->isMethod('GET')) {
            return $response;
        }

        $userId = Auth::id();
        if (!$userId || !Schema::hasTable('app_notifications')) {
            return $response;
        }

        $messages = [
            [
                'key' => 'success',
                'title' => 'Berhasil',
                'value' => $request->session()->get('success'),
            ],
            [
                'key' => 'error',
                'title' => 'Perhatian',
                'value' => $request->session()->get('error'),
            ],
        ];

        foreach ($messages as $item) {
            $message = is_string($item['value']) ? trim($item['value']) : '';
            if ($message === '') {
                continue;
            }

            $exists = AppNotification::query()
                ->where('user_id', $userId)
                ->where('title', $item['title'])
                ->where('message', $message)
                ->where('created_at', '>=', now()->subMinutes(2))
                ->exists();

            if ($exists) {
                continue;
            }

            AppNotification::create([
                'user_id' => $userId,
                'title' => $item['title'],
                'message' => $message,
                'url' => url()->current(),
                'is_read' => false,
            ]);
        }

        return $response;
    }
}
