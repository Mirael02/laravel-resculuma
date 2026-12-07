<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPosko;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PoskoStock extends Model
{
    use HasFactory;
    use BelongsToPosko;

    protected $table = 'posko_stocks';

    protected $fillable = [
        'id_posko',
        'id_item_logistik',
        'jumlah_tersedia',
        'ambang_batas_kritis',
        'status_stok',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_tersedia' => 'integer',
            'ambang_batas_kritis' => 'integer',
            'last_synced_at' => 'datetime',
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

    public function isDefisit(): bool
    {
        return $this->jumlah_tersedia <= $this->ambang_batas_kritis;
    }
}
