<?php

namespace App\Domain\Shared\Services\Sms;

use App\Domain\Shared\Contracts\SmsGatewayInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LogSmsGateway implements SmsGatewayInterface
{
    public function send(string $to, string $message, array $meta = []): array
    {
        $messageId = 'LOG-SMS-'.strtoupper(Str::random(10));
        Log::info('[SMS][log]', [
            'message_id' => $messageId,
            'to' => $to,
            'message' => $message,
            'meta' => $meta,
        ]);

        return [
            'driver' => 'log',
            'status' => 'logged',
            'to' => $to,
            'message_id' => $messageId,
        ];
    }
}
