# DEPLOYMENT CHECKLIST - Presensi Shift Security

## ✅ PRE-DEPLOYMENT

- [ ] Backup database
- [ ] Backup current code
- [ ] Stop Laragon services
- [ ] Test on staging first

## ✅ CODE DEPLOYMENT

### Backend Files (Already in place):
- [x] `app/Http/Middleware/EnforceMobileAndHttps.php`
- [x] `app/Http/Controllers/SecurityLogController.php`
- [x] `app/Http/Controllers/Concerns/ChecksMobileDevice.php` (Updated)

### Frontend Files (Already in place):
- [x] `resources/views/components/anti-bypass-script.blade.php`
- [x] `resources/views/errors/mobile-only.blade.php`
- [x] `resources/views/pegawai/presensi/index.blade.php` (Updated)

### Configuration Files (Already updated):
- [x] `bootstrap/app.php` - Middleware registered
- [x] `routes/web.php` - Routes added

### Documentation (Created):
- [x] `QUICK_START.md`
- [x] `HTTPS_SETUP.md`
- [x] `CAMERA_GPS_SETUP.md`
- [x] `SECURITY_IMPLEMENTATION.md`

## ✅ HTTPS SETUP

### Certificate Generation:
```powershell
# 1. Run PowerShell as Administrator
# 2. Execute:
$domain = "presensi-shift.local"
$sslDir = "C:\laragon\conf\ssl"
New-Item -ItemType Directory -Path $sslDir -Force | Out-Null

$opensslPath = "C:\laragon\bin\openssl\openssl.exe"
& $opensslPath req -x509 -nodes -days 365 -newkey rsa:2048 `
    -keyout "$sslDir\$domain.key" `
    -out "$sslDir\$domain.crt" `
    -subj "/C=ID/ST=Indonesia/L=Jakarta/O=Company/CN=$domain"

# Expected result:
# - $sslDir\presensi-shift.local.key (created)
# - $sslDir\presensi-shift.local.crt (created)
```

- [ ] Certificate file exists: `C:\laragon\conf\ssl\presensi-shift.local.key`
- [ ] Certificate file exists: `C:\laragon\conf\ssl\presensi-shift.local.crt`

### Virtual Host Setup:

#### Option A: Apache
- [ ] Create `C:\laragon\etc\apache2\sites-enabled\presensi-shift.conf`
- [ ] Add HTTP redirect to HTTPS
- [ ] Add HTTPS virtual host with SSL config
- [ ] Verify syntax: `httpd -t` (should say OK)

#### Option B: Nginx
- [ ] Create `C:\laragon\etc\nginx\conf.d\presensi-shift.conf`
- [ ] Add HTTP redirect to HTTPS
- [ ] Add HTTPS server block with SSL config
- [ ] Verify syntax: `nginx -t` (should say OK)

### Hosts File Update:
- [ ] Edit `C:\Windows\System32\drivers\etc\hosts` as Administrator
- [ ] Add: `127.0.0.1   presensi-shift.local`
- [ ] Verify: Open notepad as admin, then open hosts file

### Environment Configuration:
- [ ] Update `.env`: `APP_URL=https://presensi-shift.local`
- [ ] Update `.env`: `SECURE_PROXY_APP_URL=https://presensi-shift.local`

## ✅ LARAGON SETUP

- [ ] Stop all Laragon services
- [ ] Start Laragon services again
- [ ] Verify services running (green icons)
- [ ] Check logs for errors

## ✅ BROWSER SETUP

### Chrome/Edge:
- [ ] Go to Settings > Privacy and Security > Security
- [ ] Click "Manage certificates"
- [ ] Go to "Authorities" tab
- [ ] Click "Import"
- [ ] Select: `C:\laragon\conf\ssl\presensi-shift.local.crt`
- [ ] Confirm import

### Firefox:
- [ ] Go to `about:preferences#privacy`
- [ ] Scroll to "Certificates" section
- [ ] Click "View Certificates"
- [ ] Go to "Authorities" tab
- [ ] Click "Import"
- [ ] Select: `C:\laragon\conf\ssl\presensi-shift.local.crt`
- [ ] Confirm import

## ✅ VERIFICATION TESTING

### Desktop Access (Should be BLOCKED):
- [ ] Open `https://presensi-shift.local` in Chrome on desktop
- [ ] Should see error page: "Hanya Tersedia di Perangkat Mobile"
- [ ] Try F12 - DevTools should NOT open
- [ ] Try right-click - context menu should NOT appear

### Mobile Access (Should be ALLOWED):
- [ ] Open `https://presensi-shift.local` on Android/iOS
- [ ] Should display presensi page normally
- [ ] Allow camera permission when prompted
- [ ] Allow location permission when prompted
- [ ] Verify camera stream displays
- [ ] Verify GPS coordinates showing

### Security Features:
- [ ] Try F12 on mobile - should not open DevTools
- [ ] Try Ctrl+Shift+I - should not open
- [ ] Try right-click - should be disabled
- [ ] Open browser console - should be blocked

### Camera & GPS:
- [ ] Camera working on mobile
- [ ] Face detection working
- [ ] Can take photo
- [ ] GPS showing coordinates
- [ ] Can submit presensi

### Database Logging:
- [ ] Check database: `SELECT * FROM logs LIMIT 10`
- [ ] Verify security events being logged
- [ ] Verify attempted desktop access logged

## ✅ POST-DEPLOYMENT

### Documentation:
- [ ] Provide QUICK_START.md to team
- [ ] Provide CAMERA_GPS_SETUP.md to support team
- [ ] Provide HTTPS_SETUP.md to IT team

### User Communication:
- [ ] Notify users about mobile-only requirement
- [ ] Provide instructions on how to enable camera/GPS
- [ ] Provide support contact for issues
- [ ] Setup FAQ/Help section

### Monitoring:
- [ ] Setup log monitoring/alerts
- [ ] Check security events daily
- [ ] Monitor failed access attempts
- [ ] Create incident response procedure

### Training:
- [ ] Train IT team on HTTPS certificate renewal
- [ ] Train support team on troubleshooting
- [ ] Train admin on security log review
- [ ] Create runbook for common issues

## ✅ ROLLBACK PLAN (If needed)

- [ ] Keep backup of old code
- [ ] Keep backup of database
- [ ] If issues, revert code from backup
- [ ] If HTTPS issues, remove virtual host
- [ ] Restart Laragon services

## 🔧 TROUBLESHOOTING DURING DEPLOYMENT

### "HTTPS not working"
1. Check certificate files exist
2. Check virtual host config syntax
3. Check hosts file has entry
4. Check Laragon restarted
5. Check firewall not blocking 443

### "Desktop access not blocked"
1. Check middleware registered in bootstrap/app.php
2. Check routes/web.php has correct routes
3. Check browser cache cleared
4. Clear browser cookies for domain
5. Try incognito/private mode

### "Camera not working"
1. Check HTTPS working first
2. Check browser permissions allowed
3. Check device camera working (test with photo app)
4. Check browser cache cleared
5. Try different browser

### "GPS not working"
1. Check location services ON
2. Check browser permission allowed
3. Move to outdoor area
4. Wait 10-30 seconds for GPS lock
5. Check GPS accuracy (should be < 200m)

## 📊 FINAL CHECKLIST

**Code:** 
- [x] All files created
- [x] Middleware registered
- [x] Routes configured
- [x] Anti-bypass script included

**HTTPS:**
- [ ] Certificate generated
- [ ] Virtual host configured
- [ ] Hosts file updated
- [ ] .env updated
- [ ] Services restarted

**Testing:**
- [ ] Desktop blocked
- [ ] Mobile allowed
- [ ] Camera working
- [ ] GPS working
- [ ] DevTools blocked
- [ ] Logging working

**Documentation:**
- [x] QUICK_START.md
- [x] HTTPS_SETUP.md
- [x] CAMERA_GPS_SETUP.md
- [x] SECURITY_IMPLEMENTATION.md

**Team:**
- [ ] IT team trained
- [ ] Support team trained
- [ ] Users notified
- [ ] Help desk ready

**Monitoring:**
- [ ] Logs being captured
- [ ] Events visible in database
- [ ] Alerts configured
- [ ] Response procedure ready

---

## 🎯 SUCCESS CRITERIA

✅ **Deployment Successful When:**
1. Desktop users see "Mobile Only" error page
2. Mobile users can access presensi normally
3. Camera & GPS working on mobile
4. DevTools cannot be opened
5. Security events logged in database
6. HTTPS working with valid certificate
7. No JavaScript errors in browser console
8. Team trained and ready
9. Documentation complete
10. Users can perform presensi without issues

---

## 📞 SUPPORT CONTACTS

- **Technical Issues:** [Your Tech Team]
- **User Support:** [Your Support Team]
- **Certificate Renewal:** [Your IT Team]
- **Emergency:** [Your Manager]

---

**Deployment Date:** _______________
**Deployed By:** _______________
**Verified By:** _______________
**Sign-Off:** _______________
