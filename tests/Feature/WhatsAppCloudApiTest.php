<?php

namespace Tests\Feature;

use App\Services\WhatsAppCloudApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use RuntimeException;

class WhatsAppCloudApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_mock_driver_returns_simulated_message_id_without_calling_meta(): void
    {
        config([
            'services.whatsapp.driver' => 'mock',
            'services.whatsapp.phone_number_id' => null,
            'services.whatsapp.access_token' => null,
            'services.whatsapp.api_version' => null,
            'services.whatsapp.report_template' => null,
        ]);

        Http::fake();

        $messageId = app(WhatsAppCloudApiService::class)->sendReportAlert(
            '081234567890',
            'LPR-20261209-ABC123',
            'Publik',
            'Desa Contoh'
        );

        $this->assertStringStartsWith('mock_', $messageId);
        Http::assertNothingSent();
    }

    public function test_service_sends_template_using_normalized_indonesian_number(): void
    {
        config([
            'services.whatsapp.driver' => 'cloud_api',
            'services.whatsapp.phone_number_id' => '123456789',
            'services.whatsapp.access_token' => 'test-token',
            'services.whatsapp.api_version' => 'vXX.X',
            'services.whatsapp.report_template' => 'laporan_darurat_posko',
            'services.whatsapp.template_language' => 'id',
        ]);

        Http::fake([
            'graph.facebook.com/*' => Http::response([
                'messages' => [['id' => 'wamid.test-message']],
            ], 200),
        ]);

        $messageId = app(WhatsAppCloudApiService::class)->sendReportAlert(
            '081234567890',
            'LPR-20261209-ABC123',
            'Publik',
            'Desa Contoh'
        );

        $this->assertSame('wamid.test-message', $messageId);

        Http::assertSent(function (ClientRequest $request): bool {
            return $request->url() === 'https://graph.facebook.com/vXX.X/123456789/messages'
                && $request['to'] === '6281234567890'
                && $request['type'] === 'template'
                && $request['template']['name'] === 'laporan_darurat_posko';
        });
    }

    public function test_service_menolak_nomor_whatsapp_yang_tidak_valid(): void
    {
        config(['services.whatsapp.driver' => 'mock']);
        Http::fake();

        try {
            app(WhatsAppCloudApiService::class)->sendReportAlert(
                'nomor-tidak-valid',
                'LPR-20261209-ABC123',
                'Publik',
                'Desa Contoh'
            );
            $this->fail('Nomor tidak valid seharusnya ditolak.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Nomor WhatsApp petugas tidak valid. Gunakan nomor Indonesia yang aktif.',
                $exception->getMessage()
            );
        }

        Http::assertNothingSent();
    }

    public function test_service_menolak_konfigurasi_cloud_api_yang_tidak_lengkap(): void
    {
        config([
            'services.whatsapp.driver' => 'cloud_api',
            'services.whatsapp.phone_number_id' => '123456789',
            'services.whatsapp.access_token' => null,
            'services.whatsapp.api_version' => 'vXX.X',
            'services.whatsapp.report_template' => 'laporan_darurat_posko',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Konfigurasi WhatsApp Cloud API belum lengkap.');

        app(WhatsAppCloudApiService::class)->sendReportAlert(
            '081234567890',
            'LPR-20261209-ABC123',
            'Publik',
            'Desa Contoh'
        );
    }

    public function test_service_mencatat_pesan_error_ketika_cloud_api_menolak_permintaan(): void
    {
        config([
            'services.whatsapp.driver' => 'cloud_api',
            'services.whatsapp.phone_number_id' => '123456789',
            'services.whatsapp.access_token' => 'test-token',
            'services.whatsapp.api_version' => 'vXX.X',
            'services.whatsapp.report_template' => 'laporan_darurat_posko',
        ]);

        Http::fake([
            'graph.facebook.com/*' => Http::response([
                'error' => ['message' => 'Template tidak ditemukan.'],
            ], 400),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('WhatsApp Cloud API menolak permintaan: Template tidak ditemukan.');

        app(WhatsAppCloudApiService::class)->sendReportAlert(
            '081234567890',
            'LPR-20261209-ABC123',
            'Publik',
            'Desa Contoh'
        );
    }

    public function test_service_menolak_respons_sukses_tanpa_id_pesan(): void
    {
        config([
            'services.whatsapp.driver' => 'cloud_api',
            'services.whatsapp.phone_number_id' => '123456789',
            'services.whatsapp.access_token' => 'test-token',
            'services.whatsapp.api_version' => 'vXX.X',
            'services.whatsapp.report_template' => 'laporan_darurat_posko',
        ]);

        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => []], 200),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('WhatsApp Cloud API tidak mengembalikan ID pesan.');

        app(WhatsAppCloudApiService::class)->sendReportAlert(
            '081234567890',
            'LPR-20261209-ABC123',
            'Publik',
            'Desa Contoh'
        );
    }

    public function test_service_menolak_driver_whatsapp_yang_tidak_dikenal(): void
    {
        config(['services.whatsapp.driver' => 'provider_lain']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Driver WhatsApp tidak dikenal.');

        app(WhatsAppCloudApiService::class)->sendReportAlert(
            '081234567890',
            'LPR-20261209-ABC123',
            'Publik',
            'Desa Contoh'
        );
    }

    public function test_webhook_verification_requires_matching_verify_token(): void
    {
        config(['services.whatsapp.verify_token' => 'verify-secret']);

        $this->get('/webhooks/meta/whatsapp?hub.mode=subscribe&hub.verify_token=verify-secret&hub.challenge=test-challenge')
            ->assertOk()
            ->assertSeeText('test-challenge');

        $this->get('/webhooks/meta/whatsapp?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=test-challenge')
            ->assertForbidden();
    }

    public function test_webhook_rejects_invalid_signature(): void
    {
        config(['services.whatsapp.app_secret' => 'app-secret']);

        $this->call(
            'POST',
            '/webhooks/meta/whatsapp',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256=invalid'],
            '{"entry":[]}'
        )->assertUnauthorized();
    }
}
