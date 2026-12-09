<?php

namespace App\\Services;

use Illuminate\\Support\\Facades\\Http;
use Illuminate\\Support\\Str;
use RuntimeException;

class WhatsAppCloudApiService
{
    public function sendReportAlert(string $phone, string $reportCode, string $category, string $location): string
    {
        $phone = preg_replace('/\\D+/', '', $phone) ?? '';
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        } elseif (str_starts_with($phone, '8')) {
            $phone = '62' . $phone;
        }

        if (! preg_match('/^62[0-9]{8,13}$/', $phone)) {
            throw new RuntimeException('Nomor WhatsApp petugas tidak valid. Gunakan nomor Indonesia yang aktif.');
        }

        $driver = config('services.whatsapp.driver', 'cloud_api');

        if ($driver === 'mock') {
            return 'mock_' . Str::uuid()->toString();
        }

        if ($driver !== 'cloud_api') {
            throw new RuntimeException('Driver WhatsApp tidak dikenal.');
        }

        $phoneNumberId = config('services.whatsapp.phone_number_id');
        $accessToken = config('services.whatsapp.access_token');
        $apiVersion = config('services.whatsapp.api_version');
        $templateName = config('services.whatsapp.report_template');

        if (! $phoneNumberId || ! $accessToken || ! $apiVersion || ! $templateName) {
            throw new RuntimeException('Konfigurasi WhatsApp Cloud API belum lengkap.');
        }

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post("https://graph.facebook.com/{$apiVersion}/{$phoneNumberId}/messages", [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $phone,
                'type' => 'template',
                'template' => [
                    'name' => $templateName,
                    'language' => ['code' => config('services.whatsapp.template_language', 'id')],
                    'components' => [[
                        'type' => 'body',
                        'parameters' => [
                            ['type' => 'text', 'text' => $reportCode],
                            ['type' => 'text', 'text' => $category],
                            ['type' => 'text', 'text' => $location],
                        ],
                    ]],
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException(
                'WhatsApp Cloud API menolak permintaan: ' .
                $response->json('error.message', 'Respons API tidak berhasil.')
            );
        }

        $messageId = $response->json('messages.0.id');

        if (! is_string($messageId) || $messageId === '') {
            throw new RuntimeException('WhatsApp Cloud API tidak mengembalikan ID pesan.');
        }

        return $messageId;
    }
}
