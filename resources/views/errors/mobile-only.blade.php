{{-- Mobile Only Error View --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akses Ditolak - Gunakan Perangkat Mobile</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 500px;
            padding: 40px;
            text-align: center;
        }

        .icon {
            font-size: 64px;
            margin-bottom: 20px;
        }

        h1 {
            font-size: 24px;
            color: #1f2937;
            margin-bottom: 12px;
        }

        p {
            color: #6b7280;
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 24px;
        }

        .warning {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 16px;
            border-radius: 6px;
            text-align: left;
            margin-bottom: 24px;
            color: #92400e;
            font-size: 14px;
        }

        .info-box {
            background: #f3f4f6;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 24px;
            text-align: left;
        }

        .info-box h3 {
            font-size: 14px;
            color: #1f2937;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .info-box ul {
            list-style: none;
            padding-left: 0;
        }

        .info-box li {
            font-size: 13px;
            color: #6b7280;
            padding: 6px 0;
        }

        .info-box li:before {
            content: "✓ ";
            color: #10b981;
            font-weight: bold;
            margin-right: 8px;
        }

        .button-group {
            display: flex;
            gap: 12px;
            justify-content: center;
        }

        .button {
            padding: 12px 24px;
            border-radius: 8px;
            border: none;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .button-primary {
            background: #667eea;
            color: white;
            font-weight: 600;
        }

        .button-primary:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .button-secondary {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
            font-weight: 600;
        }

        .button-secondary:hover {
            background: #f9fafb;
        }

        .device-image {
            display: none;
        }

        @media (max-width: 768px) {
            .container {
                padding: 30px 20px;
            }

            h1 {
                font-size: 20px;
            }

            p {
                font-size: 14px;
            }

            .icon {
                font-size: 48px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="icon">📱</div>

        <h1>Hanya Tersedia di Perangkat Mobile</h1>

        <p>
            Sistem presensi ini hanya dapat diakses melalui perangkat mobile (smartphone atau tablet) untuk menjamin keamanan dan integritas data absensi.
        </p>

        <div class="warning">
            <strong>⚠️ Alasan Pembatasan:</strong><br>
            Pembatasan ini diterapkan untuk mencegah manipulasi data presensi dan memastikan hanya pengguna yang sah yang dapat melakukan absensi.
        </div>

        <div class="info-box">
            <h3>✅ Cara Mengakses:</h3>
            <ul>
                <li>Buka browser di smartphone atau tablet Anda</li>
                <li>Kunjungi URL presensi</li>
                <li>Login dengan akun Anda</li>
                <li>Lakukan presensi sesuai jadwal</li>
            </ul>
        </div>

        <div class="info-box">
            <h3>📋 Persyaratan Perangkat:</h3>
            <ul>
                <li>Smartphone Android atau iOS</li>
                <li>Koneksi internet aktif</li>
                <li>Kamera dan GPS yang berfungsi</li>
                <li>Browser modern (Chrome, Safari, Firefox)</li>
            </ul>
        </div>

        <div class="button-group">
            <a href="javascript:history.back()" class="button button-secondary">← Kembali</a>
            <a href="{{ route('logout') }}" class="button button-primary">Logout</a>
        </div>

        <p style="margin-top: 24px; font-size: 12px; color: #9ca3af;">
            Error Code: 403 | Akses Ditolak - Non-Mobile Device
        </p>
    </div>

    <script>
        // Prevent back button jika di desktop
        window.addEventListener('load', function() {
            if (!isMobileDevice()) {
                document.querySelector('.button-secondary').style.display = 'none';
            }
        });

        function isMobileDevice() {
            const userAgent = navigator.userAgent.toLowerCase();
            const mobilePatterns = ['mobile', 'android', 'iphone', 'ipad', 'tablet', 'phone'];
            return mobilePatterns.some(pattern => userAgent.includes(pattern));
        }
    </script>
</body>
</html>
