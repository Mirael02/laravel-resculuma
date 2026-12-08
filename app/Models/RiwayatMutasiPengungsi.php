<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;

class RiwayatMutasiPengungsi extends Model
{
    protected $table = 'riwayat_mutasi_pengungsi';

    protected $fillable = [
        'pengungsi_id', 'posko_asal_id', 'posko_tujuan_id',
        'diproses_oleh', 'tanggal_mutasi', 'catatan',
    ];

    protected function casts(): array
    {
        return ['tanggal_mutasi' => 'date'];
    }

    public function pengungsi(): BelongsTo
    {
        return $this->belongsTo(Pengungsi::class, 'pengungsi_id');
    }

    public function poskoAsal(): BelongsTo
    {
        return $this->belongsTo(Posko::class, 'posko_asal_id');
    }

    public function poskoTujuan(): BelongsTo
    {
        return $this->belongsTo(Posko::class, 'posko_tujuan_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }
}
