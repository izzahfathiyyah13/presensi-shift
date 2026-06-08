# Dokumentasi Perubahan: Dynamic Shift-Based Scheduling untuk Pengecekan Absen

## 📋 Ringkasan Perubahan

Sistem pengecekan absen otomatis (alpa) telah diubah dari **setiap 10 menit** menjadi **setelah setiap jadwal shift berakhir**.

**Tanggal Perubahan:** 3 Mei 2026

## 🔄 Perubahan Teknis

### File Dimodifikasi:
- `routes/console.php`

### Perubahan Spesifik:

#### Sebelumnya:
```php
Schedule::command('presensi:mark-alpa')->everyTenMinutes()->withoutOverlapping();
```

#### Sesudah:
```php
// Dinamis scheduling berdasarkan shift times
$shifts = Shift::all();

if ($shifts->isNotEmpty()) {
    $uniqueShiftTimes = $shifts->pluck('jam_keluar')->unique();
    
    foreach ($uniqueShiftTimes as $shiftEndTime) {
        // Parse shift time dan hitung deadline (shift_end + 1 jam)
        // Schedule pengecekan absen pada waktu deadline
        Schedule::command('presensi:mark-alpa')
            ->dailyAt($deadlineTime)
            ->withoutOverlapping();
    }
}
```

## 📊 Contoh Kasus

### Skenario: Sistem memiliki 3 shift berbeda

| Shift | Jam Masuk | Jam Keluar | Deadline Pengecekan | Keterangan |
|-------|-----------|-----------|-------------------|-----------|
| Pagi | 08:00 | 16:00 | **17:00** | 1 jam setelah shift berakhir |
| Sore | 16:00 | 23:59 | **00:59** | 1 jam setelah shift berakhir (esok hari) |
| Malam | 23:59 | 08:00 | **09:00** | 1 jam setelah shift berakhir |

### Hasil:
- Cron akan berjalan otomatis pada **17:00, 00:59, dan 09:00** setiap hari
- Pengecekan hanya dilakukan pada waktu yang relevan
- Tidak ada pengecekan yang unnecessary

## ✅ Keuntungan

| Aspek | Sebelumnya | Sesudah |
|-------|-----------|---------|
| **Frekuensi** | Setiap 10 menit (144x/hari) | Sesuai jumlah shift |
| **Akurasi** | Terganggap cek semua waktu | Precise pada deadline |
| **Performa** | High load, banyak query waste | Optimized |
| **Scalability** | Terbatas pada frekuensi | Unlimited |
| **Maintenance** | Sulit disesuaikan | Mudah, auto dari DB |

## 🚀 Cara Kerja

### 1. **Startup/Deployment**
```
Laravel service starts
  ↓
routes/console.php executed
  ↓
Query all shifts from database
  ↓
Get unique jam_keluar values
  ↓
Create schedule entries for each deadline time
```

### 2. **Daily Execution**
```
Cron daemon runs: "* * * * * php artisan schedule:run"
  ↓
Laravel checks if any scheduled task should run
  ↓
At deadline time → Execute "presensi:mark-alpa"
  ↓
Service checks for employees who didn't attend
  ↓
Auto-mark as alpa (tidak absen) if deadline passed
```

## 📋 Setup Requirements

### Ensure Cron is Running
```bash
# Ubuntu/Linux - tambahkan ke crontab
crontab -e

# Pastikan ada entry ini:
* * * * * cd /path/to/presensi-shift && php artisan schedule:run >> /dev/null 2>&1
```

### Verify Shifts Exist
```bash
# Check shifts in database
php artisan tinker
> App\Models\Shift::all()
```

### Test Schedule
```bash
# List scheduled tasks
php artisan schedule:list

# Run schedule once (for testing)
php artisan schedule:run --verbose
```

## ⚙️ Configuration

### Grace Period
- **Fixed:** 1 jam (setelah shift berakhir + 1 jam)
- **Location:** `app/Services/PresensiMarkAlpaService.php` line 37
- **Cara mengubah:**
  ```php
  $attendanceDeadline = $shiftEnd->copy()->addHour(); // Ubah addHour() ke addMinutes(30) dll
  ```

### Lookback Days
- **Default:** 7 hari ke belakang
- **Meaning:** Pengecekan hanya untuk absen dalam 7 hari terakhir
- **Dapat diubah:**
  - Via artisan command: `php artisan presensi:mark-alpa --days=14`
  - Via schedule in console.php jika ingin permanent change

## 🔍 Monitoring & Debugging

### Melihat Jadwal yang Sudah Didaftar
```bash
php artisan schedule:list

# Output contoh:
# ├─ presensi:auto-approve ....................... 00:10
# ├─ presensi:mark-alpa .......................... 17:00 (untuk shift 16:00)
# ├─ presensi:mark-alpa .......................... 00:59 (untuk shift 23:59)
# └─ presensi:generate-monthly-recaps ........... 01/month at 00:20
```

### Cek Last Execution
```bash
# Check logs
tail -f storage/logs/laravel.log | grep "presensi:mark-alpa"

# Or use Laravel Telescope jika installed
```

### Manual Testing
```bash
# Test mark-alpa untuk tanggal spesifik
php artisan presensi:mark-alpa --from=2026-05-01 --to=2026-05-03

# Test dengan custom lookback days
php artisan presensi:mark-alpa --days=14
```

## 🐛 Troubleshooting

### Jadwal tidak berjalan
**Solusi:**
1. Pastikan cron daemon sudah running: `ps aux | grep cron`
2. Pastikan Laravel dapat execute commands
3. Check log: `tail storage/logs/laravel.log`

### Shifts tidak terdeteksi
**Solusi:**
```bash
# Verify shifts exist di database
SELECT * FROM shifts;

# Jika kosong, tambahkan shifts terlebih dahulu
# Atau seed dengan: php artisan db:seed
```

### Jadwal terlalu banyak
**Jika banyak shift berbeda jam_keluar:**
- Perfectly normal, sistem dirancang untuk ini
- Tidak ada performance impact

## 📌 Catatan Penting

1. **Schedule hanya dibuat saat startup** - Jika menambah shift baru, restart Laravel
2. **Timezone consideration** - Pastikan timezone server sesuai dengan `config/app.php`
3. **Overlap protection** - `withoutOverlapping()` mencegah task duplicate jika previous execution masih running
4. **Database transaction** - Mark-alpa operation atomik, tidak ada partial updates

## 🔗 Related Files

- `app/Models/Shift.php` - Shift model dengan jam_masuk/jam_keluar
- `app/Models/ShiftSchedule.php` - Employee shift assignments
- `app/Services/PresensiMarkAlpaService.php` - Logic pengecekan absen
- `routes/console.php` - Artisan commands & scheduling

## 📚 References

- [Laravel Task Scheduling](https://laravel.com/docs/scheduling)
- [Laravel Console Commands](https://laravel.com/docs/artisan)
- Presensi System Architecture

---

**Last Updated:** 3 Mei 2026  
**Maintained By:** Development Team
