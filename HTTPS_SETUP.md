# HTTPS Setup untuk Sistem Presensi Shift

## Langkah 1: Generate Self-Signed Certificate

### Untuk Windows (PowerShell sebagai Administrator):

```powershell
# Create SSL directory
$sslDir = "C:\laragon\conf\ssl"
if (-not (Test-Path $sslDir)) {
    New-Item -ItemType Directory -Path $sslDir | Out-Null
}

# Set variables
$domain = "presensi-shift.local"
$keyFile = "$sslDir\$domain.key"
$crtFile = "$sslDir\$domain.crt"

# Generate certificate menggunakan OpenSSL (pastikan OpenSSL terinstall di Laragon)
$opensslPath = "C:\laragon\bin\openssl\openssl.exe"

if (Test-Path $opensslPath) {
    & $opensslPath req -x509 -nodes -days 365 -newkey rsa:2048 `
        -keyout $keyFile `
        -out $crtFile `
        -subj "/C=ID/ST=Indonesia/L=Jakarta/O=Company/CN=$domain"
    
    Write-Host "✓ Certificate berhasil dibuat" -ForegroundColor Green
    Write-Host "  Key: $keyFile"
    Write-Host "  Certificate: $crtFile"
} else {
    Write-Host "✗ OpenSSL tidak ditemukan di Laragon" -ForegroundColor Red
}
```

## Langkah 2: Setup Virtual Host di Laragon

### Untuk Apache:

1. Buka `C:\laragon\etc\apache2\sites-enabled\` atau `C:\laragon\etc\apache2\conf.d\`
2. Buat atau edit file `presensi-shift.conf`:

```apache
# HTTP ke HTTPS redirect
<VirtualHost *:80>
    ServerName presensi-shift.local
    DocumentRoot "C:/laragon/www/presensi-shift/public"
    <Directory "C:/laragon/www/presensi-shift/public">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    # Redirect semua HTTP ke HTTPS
    RewriteEngine On
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
</VirtualHost>

# HTTPS Virtual Host
<VirtualHost *:443>
    ServerName presensi-shift.local
    DocumentRoot "C:/laragon/www/presensi-shift/public"
    
    SSLEngine on
    SSLCertificateFile "C:/laragon/conf/ssl/presensi-shift.local.crt"
    SSLCertificateKeyFile "C:/laragon/conf/ssl/presensi-shift.local.key"
    
    # SSL Configuration
    SSLProtocol all -SSLv2 -SSLv3 -TLSv1 -TLSv1.1
    SSLCipherSuite HIGH:!aNULL:!MD5
    
    <Directory "C:/laragon/www/presensi-shift/public">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    # Laravel .htaccess
    <IfModule mod_rewrite.c>
        RewriteEngine On
        RewriteBase /
        RewriteCond %{REQUEST_FILENAME} !-f
        RewriteCond %{REQUEST_FILENAME} !-d
        RewriteRule ^ index.php [QSA,L]
    </IfModule>
</VirtualHost>
```

### Untuk Nginx:

Edit `C:\laragon\etc\nginx\conf.d\presensi-shift.conf`:

```nginx
# HTTP ke HTTPS redirect
server {
    listen 80;
    server_name presensi-shift.local;
    
    location / {
        return 301 https://$server_name$request_uri;
    }
}

# HTTPS Server
server {
    listen 443 ssl http2;
    server_name presensi-shift.local;
    
    root C:/laragon/www/presensi-shift/public;
    index index.php index.html index.htm;
    
    # SSL Configuration
    ssl_certificate C:/laragon/conf/ssl/presensi-shift.local.crt;
    ssl_certificate_key C:/laragon/conf/ssl/presensi-shift.local.key;
    
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers HIGH:!aNULL:!MD5;
    ssl_prefer_server_ciphers on;
    
    # Laravel configuration
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass 127.0.0.1:9000;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

## Langkah 3: Update Hosts File

Edit `C:\Windows\System32\drivers\etc\hosts` (jalankan sebagai Administrator):

```
127.0.0.1   presensi-shift.local
```

## Langkah 4: Update `.env`

```env
APP_URL=https://presensi-shift.local
SECURE_PROXY_APP_URL=https://presensi-shift.local
```

## Langkah 5: Update Middleware Force HTTPS

Edit `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware): void {
    // Force HTTPS di production, localhost bisa pakai HTTP untuk dev
    if (app()->environment('production')) {
        URL::forceScheme('https');
    }
})
```

## Langkah 6: Trusted Proxy Setup (Optional)

Jika menggunakan proxy atau load balancer, edit `config/trustedproxy.php`:

```php
protected $proxies = '*';
protected $headers = Request::HEADER_X_FORWARDED_ALL;
```

## Langkah 7: Import Certificate ke Browser

### Chrome/Edge:
1. Buka `Settings > Privacy and security > Security`
2. Click "Manage certificates"
3. Go to "Authorities" tab
4. Click "Import"
5. Select file: `C:\laragon\conf\ssl\presensi-shift.local.crt`

### Firefox:
1. Open `about:preferences#privacy`
2. Go to "Certificates" section
3. Click "View Certificates"
4. Go to "Authorities" tab
5. Import the certificate

## Langkah 8: Restart Laragon

1. Buka Laragon
2. Stop services
3. Restart services
4. Check di system tray untuk status

## Langkah 9: Test Connection

Buka browser dan akses: `https://presensi-shift.local`

Jika masih ada warning, sesuaikan dengan browser dan import certificate jika perlu.

## Testing Mobile

1. Pastikan mobile dan PC connected to same network
2. Update hosts di mobile jika perlu, atau akses langsung via IP
3. Buka browser di mobile dan akses: `https://192.168.x.x:443` (ganti dengan IP PC)
4. Verify bahwa hanya mobile device yang bisa akses

## Troubleshooting

### Certificate Error
- Pastikan OpenSSL terinstall
- Generate ulang certificate
- Import certificate ke browser

### HTTPS tidak force
- Check middleware di `bootstrap/app.php`
- Check `.env` APP_URL menggunakan https://

### Mobile tidak bisa akses
- Check firewall
- Check hosts file
- Verify domain/IP address

### Port 443 sudah terpakai
- Find process: `netstat -ano | findstr :443`
- Kill process: `taskkill /PID <PID> /F`
