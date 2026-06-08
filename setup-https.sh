#!/bin/bash

# ============================================================================
# HTTPS Setup Script untuk Presensi dengan Self-Signed Certificate
# ============================================================================

DOMAIN="presensi-shift.local"
CERT_DIR="/c/laragon/conf/ssl"
KEY_FILE="$CERT_DIR/$DOMAIN.key"
CRT_FILE="$CERT_DIR/$DOMAIN.crt"

echo "================================"
echo "HTTPS Setup untuk Presensi Shift"
echo "================================"

# Create SSL directory jika belum ada
if [ ! -d "$CERT_DIR" ]; then
    echo "Creating SSL directory..."
    mkdir -p "$CERT_DIR"
fi

# Check jika certificate sudah ada
if [ -f "$KEY_FILE" ] && [ -f "$CRT_FILE" ]; then
    echo "✓ Certificate sudah ada di $CERT_DIR"
else
    echo ""
    echo "Generating self-signed certificate..."
    echo "Domain: $DOMAIN"
    echo ""

    # Generate private key dan certificate
    openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
        -keyout "$KEY_FILE" \
        -out "$CRT_FILE" \
        -subj "/C=ID/ST=Indonesia/L=Jakarta/O=Company/CN=$DOMAIN"

    if [ $? -eq 0 ]; then
        echo "✓ Certificate berhasil dibuat:"
        echo "  Private Key: $KEY_FILE"
        echo "  Certificate: $CRT_FILE"
    else
        echo "✗ Gagal membuat certificate"
        exit 1
    fi
fi

echo ""
echo "================================"
echo "Langkah Berikutnya:"
echo "================================"
echo ""
echo "1. Setup di Laragon Virtual Host (Apache/Nginx):"
echo ""
echo "   Apache (.conf):"
echo "   <VirtualHost *:443>"
echo "       ServerName $DOMAIN"
echo "       DocumentRoot \"C:/laragon/www/presensi-shift/public\""
echo "       SSLEngine on"
echo "       SSLCertificateFile \"$CRT_FILE\""
echo "       SSLCertificateKeyFile \"$KEY_FILE\""
echo "   </VirtualHost>"
echo ""
echo "2. Add hosts entry (C:\\Windows\\System32\\drivers\\etc\\hosts):"
echo "   127.0.0.1  $DOMAIN"
echo ""
echo "3. Import certificate ke browser:"
echo "   Settings > Privacy & Security > Certificates"
echo "   Import: $CRT_FILE"
echo ""
echo "4. Restart Laragon services"
echo ""
echo "✓ Setup selesai!"
