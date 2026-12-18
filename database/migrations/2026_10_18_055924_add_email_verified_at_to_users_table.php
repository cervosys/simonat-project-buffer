<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Menambahkan kolom verifikasi email ke tabel users.
        // Kolom ini sudah dibuat oleh migrasi create_users_table; hanya tambah kalau belum ada.
        if (Schema::hasColumn('users', 'email_verified_at')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('email_verified_at')->nullable();
        });
    }

    public function down(): void
    {
        // Menghapus kolom jika migration dibatalkan.
        // Dibiarkan: kolom ini milik migrasi create_users_table.
    }
};