# Camera & GPS Setup untuk Sistem Presensi Mobile

## Overview

Sistem presensi memerlukan akses ke:
1. **Camera** - Untuk capture foto wajah pegawai
2. **GPS/Location** - Untuk verifikasi lokasi presensi

Kedua fitur ini hanya tersedia di perangkat mobile dan memerlukan permission dari user.

## Cara Kerja

### 1. Camera Access

#### Cara Mendapat Permission:
```javascript
// JavaScript di browser
navigator.mediaDevices.getUserMedia({
    video: {
        width: { ideal: 360 },
        height: { ideal: 480 }
    }
})
```

#### Requirements:
- **HTTPS atau localhost** - Requirement mandatory untuk akses camera
- **User permission** - Browser akan meminta izin akses kamera
- **Camera hardware** - Perangkat harus punya camera bawaan

#### Chrome Mobile:
1. Buka aplikasi presensi di browser Chrome
2. Akan muncul popup: "Chrome ingin mengakses kamera Anda"
3. Tap "Allow" untuk memberikan izin
4. Kamera akan aktif dan siap digunakan

#### Firefox Mobile:
1. Buka aplikasi presensi di Firefox
2. Akan muncul popup: "Izinkan firefox menggunakan kamera?"
3. Tap "Allow" untuk memberikan izin

#### Safari iOS:
1. Buka aplikasi presensi di Safari
2. Akan muncul popup: "Presensi-Shift" Ingin Mengakses Kamera"
3. Tap "Allow" untuk memberikan izin

### 2. GPS/Location Access

#### Cara Mendapat Permission:
```javascript
// JavaScript di browser
navigator.geolocation.getCurrentPosition(
    function(position) {
        const lat = position.coords.latitude;
        const lng = position.coords.longitude;
        const accuracy = position.coords.accuracy;
    }
);
```

#### Requirements:
- **Location Services ON** - Harus aktif di perangkat
- **Browser permission** - Harus allow location access
- **Akurat GPS** - Untuk memastikan akurasi lokasi

#### Langkah Enable di Android:

**1. Enable Location Services:**
- Settings > Location > Turn ON
- Select "High Accuracy" mode (untuk GPS + WiFi + Mobile network)

**2. Permissions di Chrome:**
- Open Chrome > Settings > Site Settings > Location
- Find presensi-shift.local
- Set to "Allow"

**3. Permissions di aplikasi:**
Ketika akses presensi, akan popup:
- "Presensi-Shift" ingin mengakses lokasi Anda?
- Tap "Allow" atau "Allow only while using the app"

#### Langkah Enable di iOS:

**1. Enable Location Services:**
- Settings > Privacy > Location Services > ON

**2. Permissions untuk Safari/app:**
- Settings > Apps/Safari > Location
- Set to "While Using"

**3. Saat pertama akses:**
- Browser akan minta permission
- Tap "Allow" untuk memberikan izin

### 3. Test Camera & GPS

#### Testing di Development:

```bash
# 1. Setup HTTPS localhost (lihat HTTPS_SETUP.md)
https://presensi-shift.local

# 2. Access presensi page
# 3. Allow permissions saat diminta
# 4. Test di mobile device yang sama network
```

#### Checklist:
- [ ] Camera stream tampil di video element
- [ ] Status box shows "Wajah terdeteksi"
- [ ] GPS status shows koordinat dan akurasi
- [ ] Radius validation working (jika location active)
- [ ] Photo dapat diambil
- [ ] Dapat submit presensi

## Troubleshooting

### Camera Issues

#### "Kamera tidak tersedia"
**Solusi:**
1. Restart browser
2. Check file permissions di system
3. Coba browser lain
4. Restart perangkat

#### "Permission denied"
**Solusi:**
1. Go to Settings > Apps > [Browser] > Permissions > Camera
2. Enable camera permission
3. Refresh page di browser
4. Allow permission popup

#### "Not secure" atau "HTTPS required"
**Solusi:**
1. Pastikan URL menggunakan HTTPS (bukan HTTP)
2. Untuk localhost, setup self-signed certificate (lihat HTTPS_SETUP.md)
3. Import certificate ke trusted store browser
4. Restart browser

#### Video stream black/tidak normal
**Solusi:**
1. Check lighting - pastikan cukup cahaya
2. Check camera lens - bersihkan dari debu
3. Check browser tab - video mungkin di-pause
4. Restart aplikasi

### GPS Issues

#### "Lokasi tidak terdeteksi"
**Solusi:**
1. Ensure Location Services ON di perangkat
2. Select "High Accuracy" mode
3. Pastikan di area terbuka (outdoor)
4. Wait 10-30 detik untuk GPS lock
5. Refresh page

#### "Akurasi GPS terlalu lemah"
**Solusi:**
1. Move ke area yang lebih terbuka
2. Disable WiFi, gunakan mobile network
3. Wait lebih lama untuk GPS stabilize
4. Try di area berbeda

#### "Permission denied"
**Solusi:**
1. Settings > Apps > [Browser] > Permissions > Location
2. Set to "Allow"
3. Refresh halaman
4. Allow permission popup

#### "Anda berada di luar radius"
**Solusi:**
1. Check lokasi yang benar (GPS coordinate)
2. Move lebih dekat ke lokasi presensi
3. Verify radius setting di admin panel
4. Verify GPS accuracy (harus < 200 meter)

## Technical Details

### Camera Configuration
```javascript
const videoConstraints = {
    video: {
        width: { ideal: 360 },
        height: { ideal: 480 },
        facingMode: 'user' // Front camera
    },
    audio: false // No audio needed
};
```

### GPS Accuracy Levels
```
- < 35m  : Excellent
- 35-80m : Good (toleransi default)
- 80-200m: Fair
- > 200m : Poor (rejected)
```

### Photo Capture Format
```
- Format: WebP
- Quality: 72%
- Size: ~360x480 px
- Max file: 2MB
```

## Security Notes

### Camera Security:
- ✓ Camera stream hanya di memory (tidak disimpan di disk)
- ✓ Photo hanya dapat diambil oleh user langsung (tidak bisa programmatic)
- ✓ Photo di-validate server-side (check ukuran, format)
- ✓ Anti-bypass script mencegah copy/paste foto

### GPS Security:
- ✓ GPS coordinates must match location radius
- ✓ Accuracy must be good (< 200 meter)
- ✓ Timestamp must be recent (< 5 minute)
- ✓ Mobile device only (cannot fake via desktop)

### Permission Security:
- ✓ Browser enforce permission model
- ✓ No access without explicit user permission
- ✓ HTTPS requirement prevents MITM
- ✓ Server-side validation of all inputs

## FAQ

**Q: Bisakah menggunakan foto dari galeri?**
A: Tidak, sistem hanya accept foto real-time dari kamera.

**Q: Bisakah menggunakan fake GPS?**
A: Sulit - system validate dengan radius dan accuracy. Server juga re-check.

**Q: Bisakah di desktop?**
A: Tidak, middleware enforce mobile device only.

**Q: Apakah data camera/GPS disimpan?**
A: Hanya foto yang disimpan di server (dalam folder storage). GPS coordinate disimpan di database untuk verification.

**Q: Apakah bisa di WiFi saja?**
A: GPS akan kurang akurat di WiFi. Gunakan mobile network (4G/5G) untuk akurasi lebih baik.

**Q: Berapa accuracy GPS yang dibutuhkan?**
A: < 200 meter secara absolute. Relative terhadap radius lokasi yang di-set.

## Next Steps

1. **Setup HTTPS** (Lihat HTTPS_SETUP.md)
2. **Test Camera** - Buka presensi di mobile, test camera
3. **Test GPS** - Ensure location services ON, test GPS
4. **Training** - Ajarkan user cara enable permissions
5. **Monitoring** - Monitor logs untuk security events

## Additional Resources

- [HTTPS_SETUP.md](HTTPS_SETUP.md) - Setup HTTPS dengan certificate
- [app/Http/Controllers/Pegawai/PresensiController.php](app/Http/Controllers/Pegawai/PresensiController.php) - Camera & GPS validation
- [resources/views/pegawai/presensi/index.blade.php](resources/views/pegawai/presensi/index.blade.php) - Front-end implementation
