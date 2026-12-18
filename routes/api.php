<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\IoTSIMONATController;

Route::prefix('iot')->group(function () {
    // 1. Alat IoT mengirim data Suhu, pH, TDS, & stok pakan ke database
    Route::post('/sensor', [IoTSIMONATController::class, 'storeSensor']);

    // 2. Alat IoT mengambil jadwal pakan otomatis & status tombol kontrol (pakan manual, filter, pompa)
    Route::get('/sync/{device_code}', [IoTSIMONATController::class, 'getSync']);

    // 3. Alat IoT melapor ke web setelah pakan selesai dilontarkan
    Route::post('/feed-done', [IoTSIMONATController::class, 'feedDone']);
});