<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Monitoring extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'device_id',
        'suhu_air',
        'ph_air',
        'tds_air',
        'waktu_baca',
        'prediksi_sisa_hari',
        'tanggal_prediksi_ganti',
        'waktu_prediksi',
        'versi_model',
    ];

    protected $casts = [
        'waktu_baca' => 'datetime',
        'tanggal_prediksi_ganti' => 'date',
        'waktu_prediksi' => 'datetime',
    ];

    public function device()
    {
        return $this->belongsTo(Device::class);
    }

    public function getStatusSuhuAttribute(): string
    {
        if ($this->suhu_air < 24 or $this->suhu_air > 32) {
            return 'Darurat';
        }
        if ($this->suhu_air < 26 or $this->suhu_air > 30) {
            return 'Waspada';
        }
        return 'Normal';
    }

    public function getStatusPhAttribute(): string
    {
        if ($this->ph_air < 6.0 or $this->ph_air > 8.5) {
            return 'Darurat';
        }
        if ($this->ph_air < 6.5 or $this->ph_air > 8.0) {
            return 'Waspada';
        }
        return 'Normal';
    }

    public function getStatusTdsAttribute(): string
    {
        if ($this->tds_air > 1000) {
            return 'Darurat';
        }
        if ($this->tds_air > 600) {
            return 'Waspada';
        }
        return 'Normal';
    }

    public function getStatusAttribute(): string
    {
        if ($this->status_suhu === 'Darurat' or $this->status_ph === 'Darurat' or $this->status_tds === 'Darurat') {
            return 'Darurat';
        }
        if ($this->status_suhu === 'Waspada' or $this->status_ph === 'Waspada' or $this->status_tds === 'Waspada') {
            return 'Waspada';
        }
        return 'Normal';
    }
}