<?php

namespace App\Http\Middleware;

use App\Services\PresensiAutoApprovalService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class TriggerPresensiAutoApproval
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $this->runAutoApproveIfDue();
        }

        return $next($request);
    }

    private function runAutoApproveIfDue(): void
    {
        $throttleKey = 'presensi:auto-approve:throttle';
        $lockKey = 'presensi:auto-approve:lock';

        if (!Cache::add($throttleKey, now()->timestamp, now()->addMinutes(10))) {
            return;
        }

        $lock = Cache::lock($lockKey, 30);

        if (!$lock->get()) {
            return;
        }

        try {
            app(PresensiAutoApprovalService::class)->run();
        } catch (\Throwable $e) {
            Cache::forget($throttleKey);
            Log::error('Auto approval presensi gagal dijalankan dari middleware.', [
                'message' => $e->getMessage(),
            ]);
        } finally {
            $lock->release();
        }
    }
}
