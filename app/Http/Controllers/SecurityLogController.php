<?php

namespace App\Http\Controllers;

use App\Models\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SecurityLogController extends Controller
{
    /**
     * Log security events dari client
     */
    public function logEvent(Request $request)
    {
        try {
            $userId = Auth::id();
            if (!$userId) {
                return response()->json(['status' => 'unauthorized'], 401);
            }

            $validated = $request->validate([
                'event_type' => 'required|string|max:50',
                'details' => 'nullable|array',
                'timestamp' => 'nullable|date',
                'user_agent' => 'nullable|string',
                'url' => 'nullable|string',
            ]);

            Log::create([
                'user_id' => $userId,
                'aktivitas' => 'Security Event - ' . $validated['event_type'],
                'keterangan' => json_encode([
                    'event_type' => $validated['event_type'],
                    'details' => $validated['details'] ?? [],
                    'timestamp' => $validated['timestamp'] ?? null,
                    'user_agent' => $validated['user_agent'] ?? null,
                    'url' => $validated['url'] ?? null,
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Security event logged',
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to log security event',
            ], 500);
        }
    }
}
