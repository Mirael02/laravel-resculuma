<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPosko;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
}
