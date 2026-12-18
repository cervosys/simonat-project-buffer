<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Tabel Murni Informasi Perangkat (Hardware)
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('device_code')->unique(); // SIMONAT-001, SIMONAT-002
            $table->string('name');                  // SIMONAT
            $table->string('device_label');           // Device 001, Device 002
            $table->string('lokasi')->nullable();    // Kolam ATP IPB
            $table->boolean('status')->default(true); // 1 = Hidup, 0 = Mati
            $table->float('stok_pakan_kg')->default(0);
            $table->float('kapasitas_maks_kg')->default(10.0);
            $table->integer('stok_pakan_persen')->default(0);
            $table->boolean('auto_feeder')->default(true);
            $table->timestamps();
        });

        // Tabel Murni Manajemen Pakan & Data Ikan (Kolam Budidaya)
        Schema::create('pakan_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('devices')->onDelete('cascade');
            $table->integer('jumlah_ikan')->default(250);
            $table->string('jenis_ikan')->default('nila_hitam');
            $table->string('fase_pertumbuhan')->default('pembesaran');
            $table->float('berat_rata_rata')->default(90);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
