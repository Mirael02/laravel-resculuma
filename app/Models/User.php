<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'id_posko',
        'nama',
        'email',
        'nomor_telepon',
        'password',
        'role',
        'is_active',
        'is_on_duty',
        'whatsapp_notifications_enabled',
        'whatsapp_opt_in_at',
        'whatsapp_opt_in_source',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_on_duty' => 'boolean',
            'whatsapp_notifications_enabled' => 'boolean',
            'whatsapp_opt_in_at' => 'datetime',
        ];
    }

    public function posko(): BelongsTo
    {
        return $this->belongsTo(Posko::class, 'id_posko');
    }

    public function verifiedPoskos(): HasMany
    {
        return $this->hasMany(Posko::class, 'verified_by');
    }

    public function verifiedLaporans(): HasMany
    {
        return $this->hasMany(LaporanWarga::class, 'verified_by');
    }

    public function recordedPengungsis(): HasMany
    {
        return $this->hasMany(Pengungsi::class, 'recorded_by');
    }

    public function logistikTransactions(): HasMany
    {
        return $this->hasMany(LogistikTransaction::class, 'id_user');
    }

    public function requestedLogistiks(): HasMany
    {
        return $this->hasMany(LogistikRequest::class, 'requested_by');
    }

    public function approvedLogistiks(): HasMany
    {
        return $this->hasMany(LogistikRequest::class, 'approved_by');
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isAdminPosko(): bool
    {
        return $this->role === 'admin_posko';
    }

    public function belongsToPosko(?int $id_posko): bool
    {
        return $id_posko !== null && (int) $this->id_posko === (int) $id_posko;
    }
}
