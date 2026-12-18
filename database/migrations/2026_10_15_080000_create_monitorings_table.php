<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel monitorings (data sensor ESP32 + hasil prediksi ML).
 * Sebelumnya tabel ini dibuat manual dan tidak punya migration, sehingga database baru
 * dari `php artisan migrate` tidak memilikinya. Aman dijalankan di database yang sudah ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('monitorings')) {
            return;
        }

        Schema::create('monitorings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('devices')->onDelete('cascade');
            $table->decimal('suhu_air', 5, 2);
            $table->decimal('ph_air', 4, 2);
            $table->decimal('tds_air', 6, 2);
            $table->timestamp('waktu_baca')->useCurrent();

            // Hasil prediksi ML (Random Forest + Regresi)
            $table->decimal('prediksi_sisa_hari', 4, 1)->nullable();
            $table->date('tanggal_prediksi_ganti')->nullable();
            $table->timestamp('waktu_prediksi')->nullable();
            $table->string('versi_model', 50)->nullable();

            // Dipakai query riwayat 6 jam untuk fitur ML
            $table->index(['device_id', 'waktu_baca']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitorings');
    }
};
