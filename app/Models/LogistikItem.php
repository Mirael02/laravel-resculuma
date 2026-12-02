<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LogistikItem extends Model
{
    use HasFactory;

    protected $table = 'logistik_items';

    protected $fillable = [
        'id_kategori',
        'kode_barang',
        'nama_barang',
        'satuan',
        'standar_kebutuhan_per_jiwa',
        'target_kelompok',
    ];

    protected function casts(): array
    {
        return [
            'standar_kebutuhan_per_jiwa' => 'decimal:2',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriLogistik::class, 'id_kategori');
    }

    public function poskoStocks(): HasMany
    {
        return $this->hasMany(PoskoStock::class, 'id_item_logistik');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(LogistikTransaction::class, 'id_item_logistik');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(LogistikRequest::class, 'id_item_logistik');
    }
}
