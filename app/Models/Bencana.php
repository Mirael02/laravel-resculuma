<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bencana extends Model
{
    use HasFactory;

    protected $table = 'bencana';

    protected $fillable = [
        'nama_bencana',
        'jenis_bencana',
        'status_gunung',
        'deskripsi_singkat',
        'radius_bahaya_km',
        'latitude_pusat',
        'longitude_pusat',
        'is_active',
        'tanggal_mulai',
    ];

    protected function casts(): array
    {
        return [
            'radius_bahaya_km' => 'decimal:2',
            'latitude_pusat' => 'decimal:7',
            'longitude_pusat' => 'decimal:7',
            'is_active' => 'boolean',
            'tanggal_mulai' => 'date',
        ];
    }

    public function poskos(): HasMany
    {
        return $this->hasMany(Posko::class, 'id_bencana');
    }

    public function laporanWargas(): HasMany
    {
        return $this->hasMany(LaporanWarga::class, 'id_bencana');
    }
}
