<?php

namespace Tests\\Feature;

use App\\Services\\WhatsAppCloudApiService;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Illuminate\\Http\\Client\\Request as ClientRequest;
use Illuminate\\Support\\Facades\\Http;
use Tests\\TestCase;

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
