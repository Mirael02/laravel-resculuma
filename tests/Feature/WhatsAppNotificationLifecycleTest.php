<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppAlert;
use App\Models\LaporanWarga;
use App\Models\NotificationLog;
use App\Models\User;
use App\Services\WhatsAppCloudApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppNotificationLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_job_memperbarui_status_dan_webhook_mencatat_pengiriman_sampai_dibaca(): void
    {
        config([
            'services.whatsapp.driver' => 'cloud_api',
            'services.whatsapp.phone_number_id' => '123456789',
            'services.whatsapp.access_token' => 'test-token',
            'services.whatsapp.api_version' => 'vXX.X',
            'services.whatsapp.report_template' => 'laporan_darurat_posko',
            'services.whatsapp.template_language' => 'id',
            'services.whatsapp.app_secret' => 'test-app-secret',
        ]);

        Http::fake([
            'graph.facebook.com/*' => Http::response([
                'messages' => [['id' => 'wamid.lifecycle-test']],
            ], 200),
        ]);

        $report = LaporanWarga::where('kode_laporan', 'LPR-20261202-001')->firstOrFail();
        $report->update(['is_wa_sent' => false, 'wa_sent_at' => null]);

        $petugas = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $log = NotificationLog::create([
            'laporan_warga_id' => $report->id,
            'user_id' => $petugas->id,
            'recipient_phone' => '081234567890',
            'status' => 'queued',
        ]);

        (new SendWhatsAppAlert($log->id))->handle(app(WhatsAppCloudApiService::class));

        $log->refresh();
        $report->refresh();

        $this->assertSame('sent', $log->status);
        $this->assertSame('wamid.lifecycle-test', $log->provider_message_id);
        $this->assertNotNull($log->accepted_at);
        $this->assertTrue((bool) $report->is_wa_sent);
        $this->assertNotNull($report->wa_sent_at);

        $this->kirimWebhookStatus('wamid.lifecycle-test', 'delivered');

        $log->refresh();
        $this->assertSame('delivered', $log->status);
        $this->assertNotNull($log->delivered_at);

        $this->kirimWebhookStatus('wamid.lifecycle-test', 'read');

        $log->refresh();
        $this->assertSame('read', $log->status);
        $this->assertNotNull($log->delivered_at);
        $this->assertNotNull($log->read_at);

        $admin = User::where('email', 'admin@resculuma.id')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.laporan-warga.index'))
            ->assertOk()
            ->assertSee('Dibaca')
            ->assertSee('ID penyedia: wamid.lifecycle-test');
    }

    public function test_webhook_mencatat_alasan_pesan_gagal_dari_penyedia(): void
    {
        config(['services.whatsapp.app_secret' => 'test-app-secret']);

        $report = LaporanWarga::where('kode_laporan', 'LPR-20261202-001')->firstOrFail();
        $log = NotificationLog::create([
            'laporan_warga_id' => $report->id,
            'recipient_phone' => '6281234567890',
            'provider_message_id' => 'wamid.lifecycle-failed',
            'status' => 'sent',
        ]);

        $this->kirimWebhookStatus('wamid.lifecycle-failed', 'failed', [
            'code' => 131000,
            'title' => 'Template pesan tidak tersedia.',
        ]);

        $log->refresh();

        $this->assertSame('failed', $log->status);
        $this->assertSame('131000', $log->error_code);
        $this->assertSame('Template pesan tidak tersedia.', $log->error_message);
    }

    public function test_status_read_tidak_mundur_ketika_webhook_delivered_datang_terlambat(): void
    {
        config(['services.whatsapp.app_secret' => 'test-app-secret']);
        $log = $this->buatLogWebhook('wamid-read-order', 'read');

        $this->kirimWebhookStatus('wamid-read-order', 'delivered');

        $this->assertSame('read', $log->fresh()->status);
    }

    public function test_status_delivered_tidak_mundur_ketika_webhook_sent_datang_terlambat(): void
    {
        config(['services.whatsapp.app_secret' => 'test-app-secret']);
        $log = $this->buatLogWebhook('wamid-delivered-order', 'delivered');

        $this->kirimWebhookStatus('wamid-delivered-order', 'sent');

        $this->assertSame('delivered', $log->fresh()->status);
    }

    public function test_webhook_duplikat_tidak_mengubah_waktu_status_yang_sudah_dicatat(): void
    {
        config(['services.whatsapp.app_secret' => 'test-app-secret']);
        $log = $this->buatLogWebhook('wamid-duplicate', 'delivered');
        $waktuDelivered = $log->delivered_at;

        $this->kirimWebhookStatus('wamid-duplicate', 'delivered');
        $this->kirimWebhookStatus('wamid-duplicate', 'delivered');

        $log->refresh();

        $this->assertSame('delivered', $log->status);
        $this->assertEquals($waktuDelivered, $log->delivered_at);
    }

    public function test_status_failed_tidak_ditindih_webhook_status_lama(): void
    {
        config(['services.whatsapp.app_secret' => 'test-app-secret']);
        $log = $this->buatLogWebhook('wamid-failed-order', 'failed');

        $this->kirimWebhookStatus('wamid-failed-order', 'sent');
        $this->kirimWebhookStatus('wamid-failed-order', 'delivered');
        $this->kirimWebhookStatus('wamid-failed-order', 'read');

        $this->assertSame('failed', $log->fresh()->status);
    }

    private function buatLogWebhook(string $messageId, string $state): NotificationLog
    {
        $report = LaporanWarga::where('kode_laporan', 'LPR-20261202-001')->firstOrFail();

        $timestamps = [];
        if (in_array($state, ['delivered', 'read'], true)) {
            $timestamps['delivered_at'] = now()->subMinute();
        }
        if ($state === 'read') {
            $timestamps['read_at'] = now()->subSeconds(30);
        }

        return NotificationLog::create([
            'laporan_warga_id' => $report->id,
            'recipient_phone' => '6281234567890',
            'provider_message_id' => $messageId,
            'status' => $state,
            ...$timestamps,
        ]);
    }

    private function kirimWebhookStatus(string $messageId, string $state, array $errors = []): void
    {
        $status = [
            'id' => $messageId,
            'status' => $state,
            'timestamp' => (string) now()->timestamp,
            'recipient_id' => '6281234567890',
        ];

        if ($errors !== []) {
            $status['errors'] = [$errors];
        }

        $payload = json_encode([
            'entry' => [[
                'changes' => [[
                    'value' => ['statuses' => [$status]],
                ]],
            ]],
        ], JSON_THROW_ON_ERROR);

        $signature = 'sha256=' . hash_hmac('sha256', $payload, 'test-app-secret');

        $this->call(
            'POST',
            '/webhooks/meta/whatsapp',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_HUB_SIGNATURE_256' => $signature,
            ],
            $payload
        )->assertOk();
    }
}
