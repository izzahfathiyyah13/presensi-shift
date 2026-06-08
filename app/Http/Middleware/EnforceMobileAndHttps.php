<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Log;
use Illuminate\Support\Facades\Auth;

class EnforceMobileAndHttps
{
    /**
     * Middleware untuk enforce mobile device dan HTTPS untuk presensi
     * 
     * @param Request $request
     * @param Closure $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Only enforce untuk route presensi
        if ($this->shouldEnforcePresensi($request)) {
            // 1. Enforce HTTPS
            if (!$request->secure() && !$this->isLocalhost($request)) {
                return redirect()->secure($request->getRequestUri())->send();
            }

            // 2. Deteksi mobile device secara ketat
            if (!$this->isStrictMobileDevice($request)) {
                return redirect()->back()->with('error', 'Presensi hanya dapat dilakukan melalui perangkat mobile (smartphone/tablet). Silakan gunakan smartphone untuk melakukan absen.');
            }

            // 3. Validasi HTTP headers untuk detect browser spoofing
            if (!$this->validateMobileHeaders($request)) {
                $this->logSecurityEvent($request, 'suspicious_headers_detected');
                return redirect()->back()->with('error', 'Deteksi perangkat tidak valid. Gunakan perangkat mobile yang resmi.');
            }

            if ($this->hasDesktopClientHints($request)) {
                $this->logSecurityEvent($request, 'desktop_client_hints_detected');
                return redirect()->back()->with('error', 'Presensi tidak dapat dilakukan dari desktop/emulator. Gunakan perangkat mobile asli.');
            }

            // 4. Deteksi jika ada indikasi screen sharing / remote access
            if ($this->detectRemoteAccess($request)) {
                $this->logSecurityEvent($request, 'remote_access_detected');
                return redirect()->back()->with('error', 'Akses dari perangkat remote tidak diizinkan. Gunakan perangkat mobile Anda sendiri.');
            }
        }

        return $next($request);
    }

    /**
     * Check apakah route memerlukan enforce presensi
     * Hanya enforce pada store, biarkan index untuk menampilkan notifikasi error
     */
    private function shouldEnforcePresensi(Request $request): bool
    {
        $presensiRoutes = [
            'pegawai.presensi.store', // Hanya block pada submit
        ];

        $currentRoute = $request->route()->getName();

        return in_array($currentRoute, $presensiRoutes);
    }

    /**
     * Strict mobile device detection dengan multiple checks
     */
    private function isStrictMobileDevice(Request $request): bool
    {
        $userAgent = $request->header('User-Agent') ?? '';

        // 1. Check User-Agent patterns
        $mobilePatterns = [
            'Android',
            'iPhone',
            'iPad',
            'iPod',
            'BlackBerry',
            'Windows Phone',
            'Opera Mini',
            'IEMobile',
            'Mobile',
            'mobile',
            'mobi',
            'Silk',
            'Kindle',
            'PlayBook',
            'BB10',
            'CrOS',
        ];

        $isMobileUA = false;
        foreach ($mobilePatterns as $pattern) {
            if (stripos($userAgent, $pattern) !== false) {
                $isMobileUA = true;
                break;
            }
        }

        if (!$isMobileUA) {
            return false;
        }

        // 2. Desktop user agents yg harus di-block
        $desktopPatterns = [
            'Windows NT',
            'Macintosh',
            'X11',
            'Linux x86_64',
        ];

        foreach ($desktopPatterns as $pattern) {
            if (stripos($userAgent, $pattern) !== false) {
                return false;
            }
        }

        // 3. Chrome DevTools emulator detection
        if (stripos($userAgent, 'HeadlessChrome') !== false) {
            return false;
        }

        // 4. Check untuk user agent yang suspicious
        if (strlen($userAgent) > 500 || strlen($userAgent) < 20) {
            return false;
        }

        return true;
    }

    private function hasDesktopClientHints(Request $request): bool
    {
        $platform = trim($request->header('Sec-CH-UA-Platform', ''), '" ');

        if ($platform === '') {
            return false;
        }

        return (bool) preg_match('/Windows|macOS|Chrome OS|Linux/i', $platform)
            && !preg_match('/Android|iOS/i', $platform);
    }

    /**
     * Validasi HTTP headers untuk detect spoofing
     */
    private function validateMobileHeaders(Request $request): bool
    {
        // Mobile devices harus punya accept-language
        if (!$request->header('Accept-Language')) {
            return false;
        }

        // Mobile devices typically punya these headers
        $acceptHeaders = $request->header('Accept') ?? '';
        if (empty($acceptHeaders)) {
            return false;
        }

        // Detect jika Accept header tidak mencukup
        if (!stripos($acceptHeaders, 'text/html')) {
            return false;
        }

        // Mobile device harus punya valid referer dari app
        // Jangan enforce terlalu ketat karena privacy concerns

        return true;
    }

    /**
     * Detect remote access / screen sharing
     */
    private function detectRemoteAccess(Request $request): bool
    {
        $userAgent = $request->header('User-Agent') ?? '';

        // Deteksi Chrome Remote Desktop
        if (stripos($userAgent, 'ChromeRemoteDesktop') !== false) {
            return true;
        }

        // Deteksi TeamViewer
        if (stripos($userAgent, 'TeamViewer') !== false) {
            return true;
        }

        // Deteksi AnyDesk
        if (stripos($userAgent, 'AnyDesk') !== false) {
            return true;
        }

        // Deteksi unknown/suspicious user agents
        $knownMobileOSes = ['Android', 'iPhone OS', 'iPad OS', 'Windows Phone', 'BlackBerry OS'];
        $hasKnownOS = false;

        foreach ($knownMobileOSes as $os) {
            if (stripos($userAgent, $os) !== false) {
                $hasKnownOS = true;
                break;
            }
        }

        // Jika user agent ada 'Mobile' keyword tapi tidak ada OS identifier, suspicious
        if (stripos($userAgent, 'Mobile') !== false && !$hasKnownOS) {
            return true;
        }

        return false;
    }

    /**
     * Check apakah localhost
     */
    private function isLocalhost(Request $request): bool
    {
        $host = $request->getHost();
        return $host === 'localhost' || $host === '127.0.0.1' || stripos($host, '.local') !== false;
    }

    /**
     * Log security event
     */
    private function logSecurityEvent(Request $request, string $eventType): void
    {
        try {
            $userId = Auth::id();
            if (!$userId) {
                return;
            }

            Log::create([
                'user_id' => $userId,
                'aktivitas' => 'Security Event',
                'keterangan' => 'Event: ' . $eventType . ' | UA: ' . $request->header('User-Agent'),
                'ip_address' => $request->ip(),
            ]);
        } catch (\Throwable $e) {
            // Fail silently
        }
    }
}
