{{-- Guard tambahan untuk halaman presensi. Validasi utama tetap dilakukan di server. --}}
<script>
(function () {
    'use strict';

    const state = {
        mobileAllowed: false,
        inspectDetected: false,
    };

    const mobileInput = document.getElementById('client_mobile_check');
    const securityInput = document.getElementById('client_security_check');
    const platformInput = document.getElementById('client_platform');
    const uaPlatformInput = document.getElementById('client_ua_platform');
    const statusBox = document.getElementById('statusBox');
    const protectedButtons = [
        document.getElementById('btnFoto'),
        document.getElementById('btnSubmit'),
    ].filter(Boolean);
    const presensiForm = document.getElementById('presensiForm');
    const video = document.getElementById('video');
    const desktopPlatformPattern = /Win32|Win64|Windows|MacIntel|MacPPC|Mac68K|Linux x86_64|Linux i686|CrOS/i;

    function hasMobileUserAgent() {
        return /Android|iPhone|iPad|iPod|Windows Phone|BlackBerry|BB10|Opera Mini|IEMobile|Mobile/i.test(navigator.userAgent || '');
    }

    function hasDesktopUserAgent() {
        return /Windows NT|Macintosh|X11|Linux x86_64|CrOS|HeadlessChrome/i.test(navigator.userAgent || '');
    }

    function hasDesktopPlatform() {
        const platformText = `${navigator.userAgentData?.platform || ''} ${navigator.platform || ''}`.trim();

        return platformText !== '' && desktopPlatformPattern.test(platformText);
    }

    function isLikelyDesktopViewportEmulator() {
        const screenWidth = Number(window.screen.width || 0);
        const screenHeight = Number(window.screen.height || 0);
        const outerWidth = Number(window.outerWidth || 0);
        const outerHeight = Number(window.outerHeight || 0);
        const innerWidth = Number(window.innerWidth || 0);

        if (!screenWidth || !screenHeight || !outerWidth || !outerHeight) {
            return false;
        }

        const screenLooksPhone = Math.min(screenWidth, screenHeight) <= 540 && Math.max(screenWidth, screenHeight) <= 950;
        const browserShellMuchBigger = outerWidth > screenWidth + 220 || outerHeight > screenHeight + 220;

        return screenLooksPhone && browserShellMuchBigger && innerWidth <= 540;
    }

    function hasMobileCapabilities() {
        const coarsePointer = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
        const touchPoints = Number(navigator.maxTouchPoints || 0);
        const smallScreen = Math.min(window.screen.width || 0, window.screen.height || 0) <= 1366;
        const hasOrientation = typeof window.orientation !== 'undefined' || (screen.orientation && smallScreen);

        return (coarsePointer || touchPoints > 0 || hasOrientation) && smallScreen;
    }

    function detectMobileDevice() {
        return hasMobileUserAgent()
            && !hasDesktopUserAgent()
            && !hasDesktopPlatform()
            && !isLikelyDesktopViewportEmulator()
            && hasMobileCapabilities();
    }

    function detectInspectMode() {
        const sizeThreshold = 170;
        const widthGap = Math.abs((window.outerWidth || 0) - (window.innerWidth || 0));
        const heightGap = Math.abs((window.outerHeight || 0) - (window.innerHeight || 0));

        if (widthGap > sizeThreshold || (heightGap > sizeThreshold && window.innerWidth > 768)) {
            return true;
        }

        const start = performance.now();
        debugger;
        return performance.now() - start > 100;
    }

    function setBlockedMessage(message) {
        if (!statusBox) {
            return;
        }

        statusBox.className = 'rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm font-semibold text-red-700';
        statusBox.textContent = message;
    }

    function stopCameraStream() {
        const stream = video?.srcObject;
        if (!stream || typeof stream.getTracks !== 'function') {
            return;
        }

        stream.getTracks().forEach((track) => track.stop());
        video.srcObject = null;
    }

    function ensureBlockedOverlay(message) {
        let overlay = document.getElementById('presensiSecurityOverlay');

        if (!overlay) {
            overlay = document.createElement('div');
            overlay.id = 'presensiSecurityOverlay';
            overlay.className = 'rounded-xl border border-red-200 bg-red-50 p-6 text-sm font-semibold text-red-800 shadow';
            presensiForm?.parentNode?.insertBefore(overlay, presensiForm);
        }

        overlay.textContent = message;
    }

    function removeBlockedOverlay() {
        document.getElementById('presensiSecurityOverlay')?.remove();
    }

    function publishState() {
        window.__presensiMobileAllowed = state.mobileAllowed;
        window.__presensiSecurityInspectDetected = state.inspectDetected;

        if (mobileInput) {
            mobileInput.value = state.mobileAllowed ? '1' : '0';
        }

        if (securityInput) {
            securityInput.value = (!state.inspectDetected && state.mobileAllowed) ? '1' : '0';
        }

        if (platformInput) {
            platformInput.value = navigator.platform || '';
        }

        if (uaPlatformInput) {
            uaPlatformInput.value = navigator.userAgentData?.platform || '';
        }

        const blocked = !state.mobileAllowed || state.inspectDetected;
        if (!state.mobileAllowed) {
            const message = 'Presensi hanya dapat dilakukan melalui perangkat mobile asli. Emulator/responsive mode desktop tidak diizinkan.';
            setBlockedMessage(message);
            ensureBlockedOverlay(message);
        } else if (state.inspectDetected) {
            const message = 'Mode inspect atau Developer Tools terdeteksi. Presensi dinonaktifkan.';
            setBlockedMessage(message);
            ensureBlockedOverlay(message);
        } else {
            removeBlockedOverlay();
        }

        if (presensiForm) {
            presensiForm.classList.toggle('hidden', blocked);
            presensiForm.setAttribute('aria-hidden', blocked ? 'true' : 'false');
        }

        if (blocked) {
            stopCameraStream();
        }

        protectedButtons.forEach((button) => {
            button.disabled = blocked || button.disabled;
            button.toggleAttribute('data-security-blocked', blocked);
            if (blocked) {
                button.setAttribute('title', 'Presensi diblokir oleh validasi keamanan perangkat.');
            } else {
                button.removeAttribute('title');
            }
        });

        window.dispatchEvent(new CustomEvent('presensi-security-state', {
            detail: {
                mobileAllowed: state.mobileAllowed,
                inspectDetected: state.inspectDetected,
            },
        }));
    }

    async function logSecurityEvent(eventType, details = {}) {
        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
            if (!csrfToken) {
                return;
            }

            await fetch('{{ route("security.log-event") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    event_type: eventType,
                    details,
                    timestamp: new Date().toISOString(),
                    user_agent: navigator.userAgent,
                    url: window.location.href,
                }),
                keepalive: true,
            });
        } catch (error) {
            // Logging keamanan tidak boleh mengganggu presensi.
        }
    }

    function refreshSecurityState() {
        const previousMobileAllowed = state.mobileAllowed;
        const previousInspectDetected = state.inspectDetected;

        state.mobileAllowed = detectMobileDevice();
        state.inspectDetected = detectInspectMode();
        publishState();

        if (!state.mobileAllowed && previousMobileAllowed !== state.mobileAllowed) {
            logSecurityEvent('presensi_non_mobile_client_blocked', {
                max_touch_points: navigator.maxTouchPoints || 0,
                screen_width: window.screen.width,
                screen_height: window.screen.height,
                platform: navigator.platform || null,
                ua_platform: navigator.userAgentData?.platform || null,
            });
        }

        if (state.inspectDetected && previousInspectDetected !== state.inspectDetected) {
            logSecurityEvent('presensi_inspect_mode_detected');
        }
    }

    document.addEventListener('keydown', function (event) {
        const key = String(event.key || '').toLowerCase();
        const blockedShortcut = event.key === 'F12'
            || ((event.ctrlKey || event.metaKey) && event.shiftKey && ['i', 'j', 'c', 'k', 'm'].includes(key));

        if (blockedShortcut) {
            event.preventDefault();
            event.stopPropagation();
            state.inspectDetected = true;
            publishState();
            logSecurityEvent('attempted_devtools_shortcut', { key: event.key });
        }
    }, true);

    document.addEventListener('contextmenu', function (event) {
        event.preventDefault();
        logSecurityEvent('attempted_right_click', { target: event.target?.tagName || null });
    }, true);

    if (presensiForm) {
        presensiForm.addEventListener('submit', function (event) {
            refreshSecurityState();

            if (!state.mobileAllowed || state.inspectDetected) {
                event.preventDefault();
                event.stopPropagation();
                setBlockedMessage('Presensi hanya bisa dari perangkat mobile dan tidak bisa saat inspect mode aktif.');
                logSecurityEvent('presensi_submit_blocked_security_state', {
                    mobile_allowed: state.mobileAllowed,
                    inspect_detected: state.inspectDetected,
                });
            }
        }, true);
    }

    refreshSecurityState();
    window.addEventListener('resize', refreshSecurityState);
    window.addEventListener('orientationchange', refreshSecurityState);
    setInterval(refreshSecurityState, 1500);
})();
</script>

<style>
    body {
        -webkit-touch-callout: none;
        -webkit-user-select: none;
        user-select: none;
    }
</style>
