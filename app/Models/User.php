<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    const ROLE_ADMIN = 'admin';
    const ROLE_USER = 'user';

    const ROLES = [
        self::ROLE_ADMIN => 'Admin',
        self::ROLE_USER => 'Pembudidaya',
    ];

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'is_active',
        'avatar',
        'last_seen_at',
        'logged_out_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_seen_at' => 'datetime',
            'logged_out_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role] ?? ucfirst($this->role);
    }

    /** Online kalau ada aktivitas dalam jendela ini (menit). */
    const ONLINE_WINDOW_MINUTES = 5;

    public function isOnline(): bool
    {
        if ($this->last_seen_at === null || ! $this->last_seen_at->gt(now()->subMinutes(self::ONLINE_WINDOW_MINUTES))) {
            return false;
        }

        return $this->logged_out_at === null || $this->last_seen_at->gt($this->logged_out_at);
    }

    public function scopeOnline($query)
    {
        return $query
            ->where('last_seen_at', '>', now()->subMinutes(self::ONLINE_WINDOW_MINUTES))
            ->where(function ($q) {
                $q->whereNull('logged_out_at')->orWhereColumn('last_seen_at', '>', 'logged_out_at');
            });
    }

    /** Aktivitas terakhir: waktu terlihat atau waktu logout, mana yang lebih baru. */
    public function getLastActiveAtAttribute(): ?\Illuminate\Support\Carbon
    {
        $times = array_filter([$this->last_seen_at, $this->logged_out_at]);

        return $times ? collect($times)->max() : null;
    }

    public function getPresenceLabelAttribute(): string
    {
        return $this->isOnline() ? 'Online' : 'Offline';
    }

    public function getPresenceDetailAttribute(): ?string
    {
        if ($this->isOnline()) {
            return null;
        }

        $last = $this->last_active_at;

        if (! $last) {
            return 'Belum pernah login';
        }

        return $last->gt(now()->subMinute())
            ? 'Terakhir aktif baru saja'
            : 'Terakhir aktif ' . $last->diffForHumans();
    }

    /** URL foto profil, atau null kalau belum ada / file-nya hilang (maka tampil ikon). */
    public function getAvatarUrlAttribute(): ?string
    {
        if (! $this->avatar || ! Storage::disk('avatars')->exists($this->avatar)) {
            return null;
        }

        return asset('uploads/avatars/' . $this->avatar);
    }
}
