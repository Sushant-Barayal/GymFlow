<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class SmsReminderService
{
    /**
     * @return array{ok: bool, status: int, error: string|null}
     */
    public function send(string $phoneNumber, string $message): array
    {
        $webhookUrl = trim((string) config('services.sms.webhook_url', ''));

        if ($webhookUrl === '') {
            return [
                'ok' => false,
                'status' => 0,
                'error' => 'SMS webhook URL is not configured.',
            ];
        }

        $apiKey = trim((string) config('services.sms.api_key', ''));

        $headers = [];

        if ($apiKey !== '') {
            $headers['X-Api-Key'] = $apiKey;
        }

        $response = Http::acceptJson()
            ->asJson()
            ->timeout(15)
            ->withHeaders($headers)
            ->post($webhookUrl, [
                'to' => $phoneNumber,
                'message' => $message,
            ]);

        return [
            'ok' => $response->successful(),
            'status' => $response->status(),
            'error' => $response->successful() ? null : $response->body(),
        ];
    }
}
