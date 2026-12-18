<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ManajemenPakan extends Model
{
    use HasFactory;

    protected $table = 'manajemen_pakans';

    protected $fillable = [
        'device_id',
        'jumlah_ikan',
        'jenis_ikan',
        'fase_pertumbuhan',
        'berat_rata_rata',
    ];

    public function device()
    {
        return $this->belongsTo(Device::class);
    }
}