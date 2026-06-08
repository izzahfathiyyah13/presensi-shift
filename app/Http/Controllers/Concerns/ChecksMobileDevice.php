<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

trait ChecksMobileDevice
{
    /**
     * Check if the request is from a mobile device (STRICT MODE)
     * dengan validasi berganda untuk prevent spoofing
     *
     * @param Request $request
     * @return bool
     */
    protected function isMobileDevice(Request $request): bool
    {
        // 1. Primary: User-Agent detection
        if (!$this->validateMobileUserAgent($request)) {
            return false;
        }

        // 2. Secondary: Validate headers yang harus ada di mobile
        if (!$this->validateMobileHeaders($request)) {
            return false;
        }

        // 3. Tertiary: Detect spoofing attempts
        if ($this->detectSpoofing($request)) {
            return false;
        }

        if ($this->hasDesktopClientHints($request)) {
            return false;
        }

        return true;
    }

    /**
     * Validasi User-Agent untuk mobile device
     */
    private function validateMobileUserAgent(Request $request): bool
    {
        $userAgent = $request->header('User-Agent') ?? '';

        // User-Agent harus ada
        if (empty($userAgent)) {
            return false;
        }

        // Pattern untuk mobile devices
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

        // Pastikan tidak ada desktop identifiers
        $desktopPatterns = [
            'Windows NT',
            'Macintosh',
            'X11',
            'Linux x86_64',
            'CrOS',
            'HeadlessChrome',
            'ChromeRemoteDesktop',
            'TeamViewer',
            'AnyDesk',
        ];

        foreach ($desktopPatterns as $pattern) {
            if (stripos($userAgent, $pattern) !== false) {
                return false;
            }
        }

        return true;
    }

    /**
     * Validasi HTTP headers yang harus ada di mobile device
     */
    private function validateMobileHeaders(Request $request): bool
    {
        // Mobile devices harus punya Accept-Language
        if (!$request->header('Accept-Language')) {
            return false;
        }

        // Accept header harus ada dan mencakup text/html
        $accept = $request->header('Accept') ?? '';
        if (empty($accept) || stripos($accept, 'text/html') === false) {
            return false;
        }

        // Chrome dari mobile biasanya punya Sec-CH-UA header
        // Tapi tidak harus ada untuk browser lain
        // So kita hanya check keberadaannya

        return true;
    }

    /**
     * Detect spoofing attempts
     */
    private function detectSpoofing(Request $request): bool
    {
        $userAgent = $request->header('User-Agent') ?? '';

        // 1. Detect remote desktop tools
        $remoteAccessPatterns = [
            'ChromeRemoteDesktop',
            'TeamViewer',
            'AnyDesk',
            'RustDesk',
            'Parsec',
        ];

        foreach ($remoteAccessPatterns as $pattern) {
            if (stripos($userAgent, $pattern) !== false) {
                return true;
            }
        }

        // 2. Suspicious length
        if (strlen($userAgent) > 500 || strlen($userAgent) < 20) {
            return true;
        }

        // 3. Multiple "Mobile" keywords (suspicious)
        $mobileCount = 0;
        $keywords = ['Mobile', 'mobile', 'mobi', 'mobile'];
        foreach ($keywords as $keyword) {
            $mobileCount += substr_count($userAgent, $keyword);
        }
        if ($mobileCount > 3) {
            return true;
        }

        // 4. Missing browser identifier untuk Android/iOS
        $isAndroid = stripos($userAgent, 'Android') !== false;
        $isIOS = stripos($userAgent, 'iPhone') !== false || 
                 stripos($userAgent, 'iPad') !== false || 
                 stripos($userAgent, 'iPod') !== false;

        if ($isAndroid) {
            // Android harus punya Chrome, Firefox, Safari, Edge, atau similiar
            $hasBrowser = preg_match('/(Chrome|Firefox|Safari|Edge|OPR|Opera|UCWEB|SogouMSE|QQBrowser)/i', $userAgent);
            if (!$hasBrowser) {
                return true;
            }
        } elseif ($isIOS) {
            // iOS harus punya Safari, Chrome, Firefox, Edge
            $hasBrowser = preg_match('/(Safari|Chrome|Firefox|CriOS|EdgiOS)/i', $userAgent);
            if (!$hasBrowser) {
                return true;
            }
        }

        return false;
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
}

