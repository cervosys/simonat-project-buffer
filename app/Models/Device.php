<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', // <-- Tambahkan ini agar bisa di-assign oleh Admin
        'device_code',
        'name',
        'device_label',
        'lokasi',
        'status',
        'stok_pakan_kg',
        'kapasitas_maks_kg',
        'stok_pakan_persen',
        'auto_feeder',
    ];

    // Relasi ke User (Pembudidaya)
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function config()
    {
        return $this->hasOne(PakanConfig::class);
    }

    public function jadwal()
    {
        return $this->hasMany(JadwalPakan::class);
    }

    public function manajemenPakan()
    {
        return $this->hasOne(ManajemenPakan::class);
    }
    // Tambahkan dua fungsi ini di bagian bawah dalam class Device
    public function monitorings()
    {
        return $this->hasMany(Monitoring::class);
    }

    public function latestMonitoring()
    {
        return $this->hasOne(Monitoring::class)->latestOfMany('waktu_baca');
    }
}