<?php

namespace App\Http\Controllers;

use App\Models\Log;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class AuthController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const SHORT_LOCK_SECONDS = 60;
    private const LONG_LOCK_SECONDS = 900;

    private function resolveOperatingSystem(?string $userAgent): string
    {
        $agent = strtolower((string) $userAgent);

        if ($agent === '') {
            return '-';
        }

        return match (true) {
            str_contains($agent, 'windows') => 'Windows',
            str_contains($agent, 'android') => 'Android',
            str_contains($agent, 'iphone'),
            str_contains($agent, 'ipad'),
            str_contains($agent, 'ios') => 'iOS',
            str_contains($agent, 'mac os'),
            str_contains($agent, 'macintosh') => 'macOS',
            str_contains($agent, 'linux') => 'Linux',
            default => 'Lainnya',
        };
    }

    private function createLoginLog(Request $request, array $attributes): void
    {
        if (Schema::hasColumn('logs', 'user_agent')) {
            $attributes['user_agent'] = $request->userAgent();
        } else {
            $os = $this->resolveOperatingSystem($request->userAgent());
            $attributes['keterangan'] = trim(($attributes['keterangan'] ?? '') . ' | OS: ' . $os, ' |');
        }

        Log::create($attributes);
    }

    private function loginThrottleBaseKey(Request $request, string $nip): string
    {
        return 'login-throttle:' . sha1($nip . '|' . $request->ip());
    }

    private function loginAttemptsKey(Request $request, string $nip): string
    {
        return $this->loginThrottleBaseKey($request, $nip) . ':attempts';
    }

    private function loginLockKey(Request $request, string $nip): string
    {
        return $this->loginThrottleBaseKey($request, $nip) . ':lock';
    }

    private function loginEscalationKey(Request $request, string $nip): string
    {
        return $this->loginThrottleBaseKey($request, $nip) . ':escalated';
    }

    private function getRemainingLockSeconds(Request $request, string $nip): int
    {
        $lockUntil = (int) Cache::get($this->loginLockKey($request, $nip), 0);

        if ($lockUntil <= now()->timestamp) {
            return 0;
        }

        return $lockUntil - now()->timestamp;
    }

    private function buildLockoutMessage(int $seconds): string
    {
        if ($seconds >= self::LONG_LOCK_SECONDS) {
            return 'Terlalu banyak percobaan login gagal. Akun dikunci selama 15 menit.';
        }

        return 'Terlalu banyak percobaan login gagal. Coba lagi dalam 1 menit.';
    }

    private function buildRemainingLockoutMessage(int $seconds): string
    {
        $minutes = intdiv($seconds, 60);
        $remainingSeconds = $seconds % 60;

        if ($minutes > 0 && $remainingSeconds > 0) {
            return "Login dikunci sementara. Coba lagi dalam {$minutes} menit {$remainingSeconds} detik.";
        }

        if ($minutes > 0) {
            return "Login dikunci sementara. Coba lagi dalam {$minutes} menit.";
        }

        return "Login dikunci sementara. Coba lagi dalam {$remainingSeconds} detik.";
    }

    private function lockoutResponse(Request $request, string $nip, string $message, int $seconds)
    {
        return back()
            ->withInput($request->only('nip'))
            ->with('login_step', 'password')
            ->with('error', $message)
            ->with('lockout_seconds', $seconds)
            ->with('lockout_until', now()->addSeconds($seconds)->timestamp);
    }

    private function recordFailedLoginAttempt(Request $request, string $nip): ?string
    {
        $attemptsKey = $this->loginAttemptsKey($request, $nip);
        $lockKey = $this->loginLockKey($request, $nip);
        $escalationKey = $this->loginEscalationKey($request, $nip);

        $attempts = (int) Cache::get($attemptsKey, 0) + 1;
        Cache::put($attemptsKey, $attempts, now()->addMinutes(30));

        if ($attempts < self::MAX_LOGIN_ATTEMPTS) {
            return null;
        }

        $isEscalated = Cache::get($escalationKey, false);
        $lockSeconds = $isEscalated ? self::LONG_LOCK_SECONDS : self::SHORT_LOCK_SECONDS;

        Cache::put($lockKey, now()->timestamp + $lockSeconds, now()->addSeconds($lockSeconds));
        Cache::put($attemptsKey, $attempts, now()->addDay());
        Cache::put($escalationKey, true, now()->addDay());

        return $this->buildLockoutMessage($lockSeconds);
    }

    private function clearLoginThrottle(Request $request, string $nip): void
    {
        Cache::forget($this->loginAttemptsKey($request, $nip));
        Cache::forget($this->loginLockKey($request, $nip));
        Cache::forget($this->loginEscalationKey($request, $nip));
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $nip = trim((string) $request->input('nip'));

        $remainingLockSeconds = $this->getRemainingLockSeconds($request, $nip);

        if ($remainingLockSeconds > 0) {
            return $this->lockoutResponse(
                $request,
                $nip,
                $this->buildRemainingLockoutMessage($remainingLockSeconds),
                $remainingLockSeconds
            );
        }

        // A-B-C: validasi format NIP (18 digit)
        $request->validate([
            'nip' => 'required|digits:18',
        ], [
            'nip.required' => 'NIP wajib diisi.',
            'nip.digits' => 'Format NIP harus 18 digit angka.',
        ]);

        // D-E: cari NIP pada tabel users
        $user = User::where('nip', $nip)->first();

        if (!$user) {
            $lockMessage = $this->recordFailedLoginAttempt($request, $nip);

            $this->createLoginLog($request, [
                'aktivitas' => 'Gagal Login',
                'keterangan' => 'User tidak ditemukan untuk NIP: ' . $nip,
                'ip_address' => $request->ip(),
            ]);

            return back()
                ->withInput($request->only('nip'))
                ->with('error', $lockMessage ?? 'User tidak ditemukan.');
        }

        // F: input password
        $request->validate([
            'password' => 'required',
        ], [
            'password.required' => 'Password wajib diisi.',
        ]);

        // G-I: cek hash password
        if (!Hash::check($request->password, $user->password)) {
            $lockMessage = $this->recordFailedLoginAttempt($request, $nip);

            $this->createLoginLog($request, [
                'user_id' => $user->id,
                'aktivitas' => 'Gagal Login',
                'keterangan' => 'Password salah',
                'ip_address' => $request->ip(),
            ]);

            $response = back()
                ->withInput($request->only('nip'))
                ->with('login_step', 'password')
                ->with('error', $lockMessage ?? 'Password salah.');

            if ($lockMessage !== null) {
                $lockSeconds = $this->getRemainingLockSeconds($request, $nip);
                $response->with('lockout_seconds', $lockSeconds)
                    ->with('lockout_until', now()->addSeconds($lockSeconds)->timestamp);
            }

            return $response;
        }

        // H: buat session login
        $this->clearLoginThrottle($request, $nip);

        Auth::login($user, true);
        $request->session()->regenerate();

        $this->createLoginLog($request, [
            'user_id' => $user->id,
            'aktivitas' => 'Login Berhasil',
            'keterangan' => 'User berhasil login ke sistem.',
            'ip_address' => $request->ip(),
        ]);

        // Redirect sesuai role
        switch ($user->role) {
            case 'admin':
                return redirect('/admin/dashboard');
            case 'pegawai':
                return redirect('/pegawai/dashboard');
            case 'atasan':
                return redirect('/atasan/dashboard');
            case 'kepegawaian':
                return redirect('/kepegawaian/dashboard');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return back()
            ->withInput($request->only('nip'))
            ->with('error', 'Role user tidak dikenali. Hubungi admin.');
    }

    public function checkNip(Request $request)
    {
        $nip = trim((string) $request->input('nip'));

        if (!preg_match('/^\d{18}$/', $nip)) {
            return response()->json([
                'exists' => false,
                'message' => 'Format NIP harus 18 digit angka.',
            ], 422);
        }

        $user = User::where('nip', $nip)->first();

        if (!$user) {
            $this->createLoginLog($request, [
                'aktivitas' => 'Gagal Login',
                'keterangan' => 'User tidak ditemukan untuk NIP: ' . $nip,
                'ip_address' => $request->ip(),
            ]);

            return response()->json([
                'exists' => false,
                'message' => 'User tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'exists' => true,
            'user' => [
                'nama' => $user->nama,
                'role' => ucfirst($user->role),
                'jabatan' => $user->jabatan,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
