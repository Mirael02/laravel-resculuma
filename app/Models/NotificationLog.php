<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationLog extends Model
{
    protected $fillable = [
        'laporan_warga_id',
        'user_id',
        'recipient_phone',
        'provider_message_id',
        'status',
        'error_code',
        'error_message',
        'accepted_at',
        'delivered_at',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
            'delivered_at' => 'datetime',
            'read_at' => 'datetime',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'queued' => 'Dalam antrean',
            'sent' => 'Diterima penyedia',
            'delivered' => 'Terkirim ke penerima',
            'read' => 'Dibaca',
            'failed' => 'Gagal',
            'simulated' => 'Simulasi (tidak dikirim)',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }

    public function laporanWarga(): BelongsTo
    {
        return $this->belongsTo(LaporanWarga::class, 'laporan_warga_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}