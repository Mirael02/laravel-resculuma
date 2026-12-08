<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogistikRequest extends Model
{
    use HasFactory;

    protected $table = 'logistik_request';

    protected $fillable = [
        'id_pemohon_posko',
        'id_sumber_posko',
        'id_item_logistik',
        'requested_by',
        'approved_by',
        'kode_request',
        'jumlah_diminta',
        'jumlah_disetujui',
        'sumber_pengadaan',
        'tingkat_urgensi',
        'status',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_diminta' => 'integer',
            'jumlah_disetujui' => 'integer',
        ];
    }

    public function poskoPemohon(): BelongsTo
    {
        return $this->belongsTo(Posko::class, 'id_pemohon_posko');
    }

    public function poskoSumber(): BelongsTo
    {
        return $this->belongsTo(Posko::class, 'id_sumber_posko');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(LogistikItem::class, 'id_item_logistik');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // Alias relasi untuk kompatibilitas dengan nama yang digunakan pada tampilan.
    public function sumberPosko(): BelongsTo
    {
        return $this->poskoSumber();
    }

    public function pemohon(): BelongsTo
    {
        return $this->requester();
    }

    public function penyetuju(): BelongsTo
    {
        return $this->approver();
    }
}
