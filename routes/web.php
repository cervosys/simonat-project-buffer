
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Middleware\TrackLastSeen;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\PakanController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\CrudAkunController;
use App\Http\Controllers\Admin\CrudDeviceController;


// ==========================================
// AUTHENTICATION
// ==========================================

// Halaman Login
Route::get('/', [LoginController::class, 'showLoginForm'])
    ->name('login');

// Proses Login
Route::post('/login', [LoginController::class, 'login'])
    ->name('login.post');

// Proses Logout
Route::post('/logout', [LoginController::class, 'logout'])
    ->name('logout');


// Ping dari browser agar pengguna yang membiarkan halaman terbuka tetap online.
// (Pencatatan waktunya dilakukan middleware TrackLastSeen.)
Route::post('/heartbeat', fn () => response()->noContent())
    ->middleware(['auth', TrackLastSeen::class])
    ->name('heartbeat');


// ==========================================
// PROFIL ADMIN DAN USER
// ==========================================

Route::middleware(['auth', TrackLastSeen::class, 'role:admin,user'])->group(function () {
    Route::get('/profil', [ProfileController::class, 'show'])
        ->name('profile.show');

    Route::post('/profil/avatar', [ProfileController::class, 'updateAvatar'])
        ->name('profile.avatar.update');

    Route::delete('/profil/avatar', [ProfileController::class, 'destroyAvatar'])
        ->name('profile.avatar.destroy');
});


// ==========================================
// MONITORING UNTUK ADMIN DAN USER
// ==========================================

Route::middleware(['auth', TrackLastSeen::class, 'role:admin,user'])->group(function () {
    Route::get('/monitoring', [MonitoringController::class, 'index'])
        ->name('monitoring');

    Route::get('/monitoring/export', [MonitoringController::class, 'exportCsv'])
        ->name('monitoring.export');

    // Auto-refresh: cek apakah ada data sensor baru dari ESP32
    Route::get('/monitoring/latest', [MonitoringController::class, 'latest'])
        ->name('monitoring.latest');

    // Polling notifikasi dashboard (jadwal pakan, sensor, stok)
    Route::get('/dashboard/notifikasi', [DashboardController::class, 'notifikasiJson'])
        ->name('dashboard.notifikasi');
});


// ==========================================
// GROUP KHUSUS ADMIN
// ==========================================

Route::middleware(['auth', TrackLastSeen::class, 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Dashboard Admin
        Route::get('/dashboard', [DashboardController::class, 'adminIndex'])
            ->name('dashboard');

        // Status online/offline akun (harus sebelum resource)
        Route::get('crud_akun/status', [CrudAkunController::class, 'status'])
            ->name('crud_akun.status');

        // CRUD Akun
        Route::resource('crud_akun', CrudAkunController::class)
            ->parameters([
                'crud_akun' => 'user',
            ]);

        // CRUD Device Admin
        Route::resource('crud_device', CrudDeviceController::class)
            ->parameters([
                'crud_device' => 'device',
            ]);
    });


// ==========================================
// DASHBOARD KHUSUS PEMBUDIDAYA / USER
// ==========================================

Route::middleware(['auth', TrackLastSeen::class, 'role:user'])
    ->prefix('pembudidaya')
    ->name('pembudidaya.')
    ->group(function () {

        // Dashboard Pembudidaya
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');
    });


// ==========================================
// DEVICE UNTUK ADMIN DAN USER
// ==========================================

Route::middleware(['auth', TrackLastSeen::class, 'role:admin,user'])
    ->prefix('pembudidaya/device')
    ->name('pembudidaya.device.')
    ->controller(DeviceController::class)
    ->group(function () {

        // Halaman Device
        Route::get('/', 'index')->name('index');

        // Kontrol Pakan Manual
        Route::post('/control/feed', 'feed')->name('feed');

        // Kontrol Filter
        Route::post('/control/filter', 'filter')->name('filter');

        // Kontrol Pompa Manual
        Route::post('/control/pump', 'manualPump')->name('pump');

        //kontrol monitorng
        Route::get('/monitoring', [MonitoringController::class, 'index']) ->name('monitoring');
    });


// ==========================================
// MANAJEMEN PAKAN UNTUK ADMIN DAN USER
// ==========================================

Route::middleware(['auth', TrackLastSeen::class, 'role:admin,user'])
    ->prefix('pembudidaya/pakan')
    ->name('pakan.')
    ->controller(PakanController::class)
    ->group(function () {

        // Halaman Utama Pakan
        Route::get('/', 'index')->name('index');

        // Menyimpan Pengaturan Ambang Batas
        Route::post('/threshold', 'storeThreshold')
            ->name('storeThreshold');

        // Menambahkan Sesi Jadwal Pakan
        Route::post('/sesi', 'storeSesi')
            ->name('storeSesi');

        // Memberi Pakan Sekarang
        Route::post('/feed-now', 'feedNow')
            ->name('feedNow');

        // Memperbarui Sesi Jadwal Pakan
        Route::put('/sesi/{id}', 'updateSesi')
            ->name('updateSesi');

        // Menghapus Sesi Jadwal Pakan
        Route::delete('/sesi/{id}', 'destroySesi')
            ->name('destroySesi');
    });
