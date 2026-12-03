<?php

namespace App\Domain\Shared\Services\Sms;

use App\Domain\Shared\Contracts\SmsGatewayInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Production Nigerian SMS gateway adapter (Termii API).
 */
class TermiiSmsGateway implements SmsGatewayInterface
{
    public function send(string $to, string $message, array $meta = []): array
    {
        $normalized = $this->normalizeNigerianPhone($to);
        $cfg = config('hotel.sms.termii', []);

        if ((bool) config('hotel.sms.live_http', false) && ! empty($cfg['api_key'])) {
            $resp = Http::acceptJson()
                ->timeout(10)
                ->post(rtrim((string) ($cfg['base_url'] ?? 'https://api.ng.termii.com'), '/').'/api/sms/send', [
                    'to' => $normalized,
                    'from' => $cfg['sender_id'] ?? 'Aurelia',
                    'sms' => $message,
                    'type' => 'plain',
                    'channel' => $cfg['channel'] ?? 'dnd',
                    'api_key' => $cfg['api_key'],
                ]);

            if ($resp->successful()) {
                return [
                    'driver' => 'termii',
                    'status' => 'sent',
                    'to' => $normalized,
                    'message_id' => (string) ($resp->json('message_id') ?? 'TERMII-'.Str::random(8)),
                ];
            }

            Log::warning('[SMS][termii] delivery error', ['status' => $resp->status(), 'body' => $resp->body()]);
        }

        $messageId = 'TERMII-SIM-'.strtoupper(Str::random(8));
        Log::info('[SMS][termii-simulated]', ['message_id' => $messageId, 'to' => $normalized, 'message' => $message, 'meta' => $meta]);

        return [
            'driver' => 'termii',
            'status' => 'simulated',
            'to' => $normalized,
            'message_id' => $messageId,
        ];
    }

    private function normalizeNigerianPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            return '234'.substr($digits, 1);
        }

        return $digits;
    }
}
