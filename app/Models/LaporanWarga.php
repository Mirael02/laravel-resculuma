<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaporanWarga extends Model
{
    use HasFactory;

    protected $table = 'laporan_warga';

    protected $fillable = [
        'id_bencana',
        'id_posko',
        'verified_by',
        'kode_laporan',
        'client_submission_id',
        'nama_pelapor',
        'no_whatsapp_pelapor',
        'kategori_pelapor',
        'deskripsi_kejadian',
        'lokasi_detail',
        'latitude',
        'longitude',
        'foto_bukti',
        'status_laporan',
        'is_wa_sent',
        'wa_sent_at',
        'catatan_petugas',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_wa_sent' => 'boolean',
            'wa_sent_at' => 'datetime',
        ];
    }

    public function bencana(): BelongsTo
    {
        return $this->belongsTo(Bencana::class, 'id_bencana');
    }

    public function posko(): BelongsTo
    {
        return $this->belongsTo(Posko::class, 'id_posko');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class, 'laporan_warga_id');
    }
}
