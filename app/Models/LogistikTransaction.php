<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogistikTransaction extends Model
{
    use HasFactory;

    protected $table = 'logistik_transactions';

    protected $fillable = [
        'id_posko',
        'id_item_logistik',
        'id_user',
        'kode_transaksi',
        'jenis_transaksi',
        'jumlah',
        'sumber_atau_tujuan',
        'keterangan',
        'bukti_foto',
        'is_public_audit',
        'tanggal_transaksi',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'is_public_audit' => 'boolean',
            'tanggal_transaksi' => 'datetime',
        ];
    }

    public function posko(): BelongsTo
    {
        return $this->belongsTo(Posko::class, 'id_posko');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(LogistikItem::class, 'id_item_logistik');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}
