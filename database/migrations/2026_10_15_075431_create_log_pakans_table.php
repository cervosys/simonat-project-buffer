<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_pakans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('devices')->onDelete('cascade');
            $table->string('hari');      // Misal: Senin, Selasa / 14 Oct
            $table->float('total_kg');   // Total pakan per hari (kg)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_pakans');
    }
};