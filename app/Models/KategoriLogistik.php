<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriLogistik extends Model
{
    use HasFactory;

    protected $table = 'kategori_logistik';

    protected $fillable = [
        'nama_kategori',
        'slug',
        'deskripsi',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(LogistikItem::class, 'id_kategori');
    }
}
