<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class TelegramNotifier
{
    public function sendMessage(?string $chatId, string $message): bool
    {
        $token = AppSetting::getValue('telegram_bot_token', config('services.telegram.bot_token'));

        if (!$token || !$chatId) {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(10)
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $message,
                    'disable_web_page_preview' => true,
                ]);

            return $response->successful();
        } catch (ConnectionException $e) {
            if (!app()->environment('local')) {
                return false;
            }

            // Fallback for local dev environments with broken CA bundle.
            try {
                $response = Http::withoutVerifying()
                    ->asForm()
                    ->timeout(10)
                    ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                        'chat_id' => $chatId,
                        'text' => $message,
                        'disable_web_page_preview' => true,
                    ]);

                return $response->successful();
            } catch (\Throwable $e) {
                return false;
            }
        } catch (\Throwable $e) {
            // silent fail to avoid breaking primary business flow
            return false;
        }
    }
}
