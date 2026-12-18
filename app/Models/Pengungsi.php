<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPosko;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pengungsi extends Model
{
    use HasFactory;
    use BelongsToPosko;

    protected $table = 'pengungsi';

    protected $fillable = [
        'id_posko',
        'recorded_by',
        'nik',
        'nama_lengkap',
        'jenis_kelamin',
        'usia',
        'desa_asal',
        'kecamatan_asal',
        'kelompok_rentan',
        'kebutuhan_khusus',
        'status_pengungsi',
        'tanggal_masuk',
        'tanggal_keluar',
    ];

    protected function casts(): array
    {
        return [
            'usia' => 'integer',
            'tanggal_masuk' => 'date',
            'tanggal_keluar' => 'date',
        ];
    }

    public function posko(): BelongsTo
    {
        return $this->belongsTo(Posko::class, 'id_posko');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function kelompokRentan(): BelongsToMany
    {
        return $this->belongsToMany(
            KelompokRentanPengungsi::class,
            'pengungsi_kelompok_rentan',
            'pengungsi_id',
            'kategori',
            'id',
            'kode'
        )->withPivot(['diverifikasi_oleh', 'diverifikasi_pada'])->withTimestamps();
    }

    public function riwayatMutasi(): HasMany
    {
        return $this->hasMany(RiwayatMutasiPengungsi::class, 'pengungsi_id')->latest('tanggal_mutasi');
    }

    public function sinkronkanKategoriRentan(array $kategori, ?int $verifikatorId = null): void
    {
        $kategori = array_values(array_unique($kategori));
        $this->kelompokRentan()->sync(array_fill_keys($kategori, [
            'diverifikasi_oleh' => $verifikatorId,
            'diverifikasi_pada' => now(),
        ]));

        $this->forceFill(['kelompok_rentan' => $kategori[0] ?? null])->save();
    }
}
