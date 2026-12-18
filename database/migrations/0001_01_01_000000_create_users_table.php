
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            // Primary key pengguna.
            $table->id();

            // Informasi identitas pengguna.
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->nullable()->unique();

            // Waktu verifikasi email, boleh kosong.
            $table->timestamp('email_verified_at')->nullable();

            // Informasi autentikasi.
            $table->string('password');
            $table->rememberToken();

            // Pengaturan hak akses dan status akun SIMONAT.
            $table->string('role')->default('user');
            $table->boolean('is_active')->default(true);

            // Waktu pembuatan dan pembaruan data.
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
