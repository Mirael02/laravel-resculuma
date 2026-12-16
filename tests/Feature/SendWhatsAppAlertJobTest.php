<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppAlert;
use App\Models\LaporanWarga;
use App\Models\NotificationLog;
use App\Models\User;
use App\Services\WhatsAppCloudApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class SendWhatsAppAlertJobTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        config(['services.whatsapp.driver' => 'mock']);
    }

    public function test_mock_driver_mencatat_simulasi_tanpa_menandai_laporan_terkirim(): void
    {
        $report = $this->reportBelumTerkirim();
        $log = $this->buatLog($report);

        (new SendWhatsAppAlert($log->id))->handle(app(WhatsAppCloudApiService::class));

        $log->refresh();
        $report->refresh();

        $this->assertSame('simulated', $log->status);
        $this->assertStringStartsWith('mock_', $log->provider_message_id);
        $this->assertNull($log->accepted_at);
        $this->assertFalse($report->is_wa_sent);
        $this->assertNull($report->wa_sent_at);
    }

    public function test_job_yang_sudah_berhasil_diproses_tidak_mengirim_ulang_pesan(): void
    {
        $report = $this->reportBelumTerkirim();
        $log = $this->buatLog($report);

        $service = $this->mock(WhatsAppCloudApiService::class);
        $service->shouldReceive('sendReportAlert')
            ->once()
            ->andReturn('mock_first-message');

        $job = new SendWhatsAppAlert($log->id);
        $job->handle($service);
        $job->handle($service);

        $this->assertSame('simulated', $log->fresh()->status);
        $this->assertSame('mock_first-message', $log->fresh()->provider_message_id);
    }

    public function test_kegagalan_pengiriman_dicatat_dan_job_memiliki_konfigurasi_percobaan_ulang(): void
    {
        $report = $this->reportBelumTerkirim();
        $log = $this->buatLog($report);
        $exception = new RuntimeException('Layanan WhatsApp sedang tidak tersedia.');

        $service = $this->mock(WhatsAppCloudApiService::class);
        $service->shouldReceive('sendReportAlert')
            ->once()
            ->andThrow($exception);

        try {
            (new SendWhatsAppAlert($log->id))->handle($service);
            $this->fail('Job seharusnya meneruskan exception agar antrean dapat mencoba ulang.');
        } catch (RuntimeException $thrown) {
            $this->assertSame($exception->getMessage(), $thrown->getMessage());
        }

        $this->assertSame('failed', $log->fresh()->status);
        $this->assertSame($exception->getMessage(), $log->fresh()->error_message);

        $job = new SendWhatsAppAlert($log->id);
        $this->assertSame(3, $job->tries);
        $this->assertSame([30, 120, 300], $job->backoff());
    }

    public function test_callback_failed_mencatat_kegagalan_setelah_percobaan_habis(): void
    {
        $report = $this->reportBelumTerkirim();
        $log = $this->buatLog($report);
        $exception = new RuntimeException('Batas percobaan pengiriman tercapai.');

        (new SendWhatsAppAlert($log->id))->failed($exception);

        $this->assertSame('failed', $log->fresh()->status);
        $this->assertSame($exception->getMessage(), $log->fresh()->error_message);
    }

    public function test_callback_failed_tidak_menimpa_status_notifikasi_terminal(): void
    {
        $report = $this->reportBelumTerkirim();
        $petugasId = User::where('email', 'candipuro@resculuma.id')->value('id');
        $exception = new RuntimeException('Percobaan ulang sudah habis.');

        foreach (['delivered', 'read', 'simulated'] as $status) {
            $log = NotificationLog::create([
                'laporan_warga_id' => $report->id,
                'user_id' => $petugasId,
                'recipient_phone' => '081233445566',
                'status' => $status,
                'error_message' => null,
            ]);

            (new SendWhatsAppAlert($log->id))->failed($exception);

            $this->assertSame($status, $log->fresh()->status);
            $this->assertNull($log->fresh()->error_message);
        }
    }

    private function reportBelumTerkirim(): LaporanWarga
    {
        $report = LaporanWarga::query()
            ->where('kode_laporan', 'LPR-20261202-001')
            ->firstOrFail();

        $report->update([
            'is_wa_sent' => false,
            'wa_sent_at' => null,
        ]);

        return $report;
    }

    private function buatLog(LaporanWarga $report): NotificationLog
    {
        return NotificationLog::create([
            'laporan_warga_id' => $report->id,
            'user_id' => User::where('email', 'candipuro@resculuma.id')->value('id'),
            'recipient_phone' => '081233445566',
            'status' => 'queued',
        ]);
    }
}
