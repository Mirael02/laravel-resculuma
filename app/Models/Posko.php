<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Posko extends Model
{
    use HasFactory;

    protected $table = 'posko';

    protected $fillable = [
        'id_bencana',
        'diajukan_oleh',
        'verified_by',
        'kode_posko',
        'nama_posko',
        'jenis_posko',
        'kecamatan',
        'desa',
        'alamat_lengkap',
        'latitude',
        'longitude',
        'kapasitas_maks',
        'nama_koordinator',
        'no_hp_koordinator',
        'status_verifikasi',
        'status_operasional',
        'verified_at',
        'catatan_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'kapasitas_maks' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    public function bencana(): BelongsTo
    {
        return $this->belongsTo(Bencana::class, 'id_bencana');
    }

    public function pemohon(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'id_posko');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(PoskoStock::class, 'id_posko');
    }

    public function pengungsis(): HasMany
    {
        return $this->hasMany(Pengungsi::class, 'id_posko');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(LogistikTransaction::class, 'id_posko');
    }

    public function laporanWargas(): HasMany
    {
        return $this->hasMany(LaporanWarga::class, 'id_posko');
    }

    public function outgoingRequests(): HasMany
    {
        return $this->hasMany(LogistikRequest::class, 'id_pemohon_posko');
    }

    public function incomingRequests(): HasMany
    {
        return $this->hasMany(LogistikRequest::class, 'id_sumber_posko');
    }

    public function getTotalPengungsi(): int
    {
        return $this->pengungsis()->where('status_pengungsi', 'terdaftar')->count();
    }

    public function getPersentaseKapasitas(): float
    {
        if ($this->kapasitas_maks <= 0) {
            return 0.0;
        }

        return round(($this->getTotalPengungsi() / $this->kapasitas_maks) * 100, 2);
    }
}
