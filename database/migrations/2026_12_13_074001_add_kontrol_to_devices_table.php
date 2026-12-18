<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom kontrol "Beri Pakan Sekarang" (web -> ESP32).
 * Sebelumnya migration ini kosong dan kolomnya hanya ditambah lewat fix_devices_simonat.sql,
 * sehingga database baru tidak punya kolom ini. Dibuat aman untuk database yang sudah punya kolomnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            if (!Schema::hasColumn('devices', 'trigger_feed')) {
                $table->boolean('trigger_feed')->default(false)->after('auto_feeder');
            }
            if (!Schema::hasColumn('devices', 'target_porsi_gram')) {
                $table->double('target_porsi_gram')->default(50)->after('trigger_feed');
            }
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            foreach (['target_porsi_gram', 'trigger_feed'] as $col) {
                if (Schema::hasColumn('devices', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
