<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SecurityLogController;
use App\Http\Controllers\Admin\LaporanController as AdminLaporanController;
use App\Http\Controllers\Admin\PresensiLocationController;
use App\Http\Controllers\Admin\ShiftController;
use App\Http\Controllers\Admin\ShiftScheduleController;
use App\Http\Controllers\Admin\UnitKerjaController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Atasan\ValidasiPresensiController;
use App\Http\Controllers\Kepegawaian\IzinController;
use App\Http\Controllers\Kepegawaian\LaporanController;
use App\Http\Controllers\Pegawai\LaporanController as PegawaiLaporanController;
use App\Http\Controllers\Pegawai\ShiftScheduleController as PegawaiShiftScheduleController;
use App\Http\Controllers\Pegawai\PresensiController;

/*
|--------------------------------------------------------------------------
| AUTH ROUTES
|--------------------------------------------------------------------------
*/

Route::redirect('/', '/login');

Route::controller(AuthController::class)->group(function () {
    Route::get('/login', 'showLogin')->name('login');
    Route::post('/login/check-nip', 'checkNip')->name('login.check-nip');
    Route::post('/login', 'login')->name('login.process');
    Route::post('/logout', 'logout')->name('logout');
});

/*
|--------------------------------------------------------------------------
| ROLE BASED ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {
    Route::post('/notifikasi/read-all', [NotificationController::class, 'markAllRead'])
        ->name('notifications.read.all');
    Route::post('/notifikasi/{id}/read', [NotificationController::class, 'markRead'])
        ->name('notifications.read.one');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/setelan', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/setelan', [SettingController::class, 'update'])->name('settings.update');

    /*
    |--------------------------------------------------------------------------
    | ADMIN ROUTES
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {

            // ================= DASHBOARD =================
            Route::get('/dashboard', [DashboardController::class, 'admin'])
                ->name('dashboard');
            Route::get('/logs', [DashboardController::class, 'adminLogs'])
                ->name('logs.index');

            // ================= KELOLA USER =================
            Route::get('/users', [UserController::class, 'index'])
                ->name('users.index');
            Route::get('/users/role/{role}', [UserController::class, 'rolePage'])
                ->name('users.role');
            Route::resource('users', UserController::class)
                ->except(['index']);

            /*
            |--------------------------------------------------------------------------
            | MASTER SHIFT
            |--------------------------------------------------------------------------
            */
            Route::resource('shift', ShiftController::class)
                ->except(['show'])
                ->names('shift');

            /*
            |--------------------------------------------------------------------------
            | JADWAL SHIFT (LENGKAP)
            |--------------------------------------------------------------------------
            */
            Route::resource('shift-schedule', ShiftScheduleController::class)
                ->names('shift.schedule');

            Route::put('shift-schedule/{user}/weekly', [ShiftScheduleController::class, 'updateWeekly'])
                ->name('shift.schedule.weekly.update');
            Route::put('shift-schedule/weekly-all/update', [ShiftScheduleController::class, 'updateWeeklyBulk'])
                ->name('shift.schedule.weekly.bulk.update');

            Route::get('/laporan-presensi', [AdminLaporanController::class, 'index'])
                ->name('laporan.index');
            Route::get('/laporan-presensi/cetak', [AdminLaporanController::class, 'print'])
                ->name('laporan.print');
            Route::put('/laporan-presensi/rekap-bulanan/{recap}/pending', [AdminLaporanController::class, 'returnRecapToPending'])
                ->name('laporan.rekap.return-pending');

            Route::get('/master-lokasi', [PresensiLocationController::class, 'index'])
                ->name('locations.index');
            Route::get('/master-lokasi/create', [PresensiLocationController::class, 'create'])
                ->name('locations.create');
            Route::post('/master-lokasi', [PresensiLocationController::class, 'store'])
                ->name('locations.store');
            Route::post('/master-lokasi/parse-link', [PresensiLocationController::class, 'parseGoogleMaps'])
                ->name('locations.parse-link');
            Route::get('/master-lokasi/{location}/edit', [PresensiLocationController::class, 'edit'])
                ->name('locations.edit');
            Route::put('/master-lokasi/{location}', [PresensiLocationController::class, 'update'])
                ->name('locations.update');
            Route::delete('/master-lokasi/{location}', [PresensiLocationController::class, 'destroy'])
                ->name('locations.destroy');
            Route::patch('/master-lokasi/{location}/toggle-active', [PresensiLocationController::class, 'toggleActive'])
                ->name('locations.toggle-active');

            Route::get('/unit-kerja', [UnitKerjaController::class, 'index'])
                ->name('units.index');
            Route::get('/unit-kerja/create', [UnitKerjaController::class, 'create'])
                ->name('units.create');
            Route::post('/unit-kerja', [UnitKerjaController::class, 'store'])
                ->name('units.store');
            Route::get('/unit-kerja/{unit}/edit', [UnitKerjaController::class, 'edit'])
                ->name('units.edit');
            Route::put('/unit-kerja/{unit}', [UnitKerjaController::class, 'update'])
                ->name('units.update');
            Route::delete('/unit-kerja/{unit}', [UnitKerjaController::class, 'destroy'])
                ->name('units.destroy');
        });

    /*
    |--------------------------------------------------------------------------
    | PEGAWAI
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:pegawai')
        ->prefix('pegawai')
        ->name('pegawai.')
        ->group(function () {

            Route::get('/dashboard', [DashboardController::class, 'pegawai'])
                ->name('dashboard');

            Route::get('/presensi', [PresensiController::class, 'index'])
                ->name('presensi.index');

            Route::post('/presensi', [PresensiController::class, 'store'])
                ->name('presensi.store');

            Route::get('/riwayat-presensi', [PresensiController::class, 'riwayat'])
                ->name('presensi.riwayat');
            Route::get('/jadwal-shift', [PegawaiShiftScheduleController::class, 'index'])
                ->name('shift.schedule.index');
            Route::get('/laporan-presensi', [PegawaiLaporanController::class, 'index'])
                ->name('laporan.index');
            Route::get('/laporan-presensi/rekap-bulanan/{recap}', [PegawaiLaporanController::class, 'monthlyPreview'])
                ->name('laporan.rekap.preview');
            Route::get('/laporan-presensi/export/pdf', [PegawaiLaporanController::class, 'exportPdf'])
                ->name('laporan.export.pdf');
            Route::get('/laporan-presensi/export/excel', [PegawaiLaporanController::class, 'exportExcel'])
                ->name('laporan.export.excel');
            Route::put('/laporan-presensi/rekap-bulanan/{recap}/approve', [PegawaiLaporanController::class, 'approveMonthlyRecap'])
                ->name('laporan.rekap.approve');
        });

    /*
    |--------------------------------------------------------------------------
    | ATASAN
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:atasan')
        ->prefix('atasan')
        ->name('atasan.')
        ->group(function () {

            Route::get('/dashboard', [DashboardController::class, 'atasan'])
                ->name('dashboard');

            Route::get('/validasi-presensi', [ValidasiPresensiController::class, 'index'])
                ->name('presensi.validasi');
            Route::get('/riwayat-validasi', [ValidasiPresensiController::class, 'history'])
                ->name('presensi.history');
            Route::put('/validasi-presensi/{id}/approve', [ValidasiPresensiController::class, 'approve'])
                ->name('presensi.approve');
            Route::put('/validasi-presensi/{id}/reject', [ValidasiPresensiController::class, 'reject'])
                ->name('presensi.reject');
        });

    /*
    |--------------------------------------------------------------------------
    | KEPEGAWAIAN
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:kepegawaian')
        ->prefix('kepegawaian')
        ->name('kepegawaian.')
        ->group(function () {

            Route::get('/dashboard', [DashboardController::class, 'kepegawaian'])
                ->name('dashboard');

            Route::get('/izin', [IzinController::class, 'index'])
                ->name('izin.index');
            Route::post('/izin', [IzinController::class, 'store'])
                ->name('izin.store');
            Route::get('/izin/{izin}/dokumen', [IzinController::class, 'dokumen'])
                ->name('izin.dokumen');

            Route::get('/master-lokasi', [PresensiLocationController::class, 'index'])
                ->name('locations.index');
            Route::put('/master-lokasi/penetapan', [PresensiLocationController::class, 'assignPegawaiLocations'])
                ->name('locations.assign');

            Route::get('/laporan-presensi', [LaporanController::class, 'index'])
                ->name('laporan.index');
            Route::get('/laporan-presensi/cetak', [LaporanController::class, 'print'])
                ->name('laporan.print');
            Route::put('/laporan-presensi/rekap-bulanan/{recap}/pending', [LaporanController::class, 'returnRecapToPending'])
                ->name('laporan.rekap.return-pending');
        });
    
});

/*
|--------------------------------------------------------------------------
| SECURITY & API ROUTES
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {
    Route::post('/security/log-event', [SecurityLogController::class, 'logEvent'])
        ->name('security.log-event');
});



