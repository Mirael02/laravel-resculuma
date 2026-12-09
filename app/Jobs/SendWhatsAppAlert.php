<?php

namespace App\Jobs;

use App\Models\LaporanWarga;
use App\Models\NotificationLog;
use App\Services\WhatsAppCloudApiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class SendWhatsAppAlert implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public int $notificationLogId)
    {
    }

    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public function handle(WhatsAppCloudApiService $whatsApp): void
    {
        $log = NotificationLog::with('laporanWarga')->findOrFail($this->notificationLogId);

        if ($log->provider_message_id || in_array($log->status, ['delivered', 'read'], true)) {
            return;
        }

        try {
            $report = $log->laporanWarga;
            $messageId = $whatsApp->sendReportAlert(
                $log->recipient_phone,
                $report->kode_laporan,
                ucfirst(str_replace('_', ' ', $report->kategori_pelapor)),
                $report->lokasi_detail
            );

            $log->update([
                'provider_message_id' => $messageId,
                'status' => 'sent',
                'accepted_at' => now(),
                'error_code' => null,
                'error_message' => null,
            ]);

            $report->update([
                'is_wa_sent' => true,
                'wa_sent_at' => $report->wa_sent_at ?? now(),
            ]);
        } catch (Throwable $exception) {
            $log->update([
                'status' => 'failed',
                'error_message' => mb_substr($exception->getMessage(), 0, 2000),
            ]);

            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        NotificationLog::whereKey($this->notificationLogId)
            ->whereNotIn('status', ['delivered', 'read'])
            ->update([
                'status' => 'failed',
                'error_message' => mb_substr($exception?->getMessage() ?? 'Pengiriman gagal.', 0, 2000),
            ]);
    }
}