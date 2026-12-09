<?php

namespace App\Http\Controllers;

use App\Models\NotificationLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class WhatsAppWebhookController extends Controller
{
    public function verify(Request $request): Response
    {
        $mode = $request->query('hub_mode', $request->query('hub.mode'));
        $token = $request->query('hub_verify_token', $request->query('hub.verify_token'));
        $challenge = $request->query('hub_challenge', $request->query('hub.challenge'));

        $verifyToken = (string) config('services.whatsapp.verify_token');

        if ($mode === 'subscribe'
            && $verifyToken !== ''
            && is_string($token)
            && hash_equals($verifyToken, $token)
            && is_string($challenge)) {
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        return response('Forbidden', 403);
    }

    public function receive(Request $request): JsonResponse
    {
        $appSecret = (string) config('services.whatsapp.app_secret');
        $signature = (string) $request->header('X-Hub-Signature-256');
        $expected = 'sha256=' . hash_hmac('sha256', $request->getContent(), $appSecret);

        abort_if($appSecret === '' || $signature === '' || ! hash_equals($expected, $signature), 401);

        $payload = $request->json()->all();

        foreach (($payload['entry'] ?? []) as $entry) {
            foreach (($entry['changes'] ?? []) as $change) {
                foreach (($change['value']['statuses'] ?? []) as $status) {
                    $messageId = $status['id'] ?? null;
                    $state = $status['status'] ?? null;

                    if (! is_string($messageId) || ! in_array($state, ['sent', 'delivered', 'read', 'failed'], true)) {
                        continue;
                    }

                    $log = NotificationLog::where('provider_message_id', $messageId)->first();
                    if (! $log) {
                        continue;
                    }

                    $updates = ['status' => $state];
                    if ($state === 'delivered') {
                        $updates['delivered_at'] = now();
                    } elseif ($state === 'read') {
                        $updates['read_at'] = now();
                        $updates['delivered_at'] = $log->delivered_at ?? now();
                    } elseif ($state === 'failed') {
                        $error = $status['errors'][0] ?? [];
                        $updates['error_code'] = isset($error['code']) ? (string) $error['code'] : null;
                        $updates['error_message'] = $error['title'] ?? 'Pesan gagal dikirim.';
                    }

                    $log->update($updates);
                }
            }
        }

        return response()->json(['received' => true]);
    }
}