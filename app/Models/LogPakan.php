<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LogPakan extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_id',
        'hari',
        'total_kg',
    ];

    public function device()
    {
        return $this->belongsTo(Device::class);
    }
}