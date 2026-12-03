<?php

namespace App\Domain\Shared\Services\Sms;

use App\Domain\Shared\Contracts\WhatsAppGatewayInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LogWhatsAppGateway implements WhatsAppGatewayInterface
{
    public function sendTemplate(string $phone, string $templateName, string $body, array $metadata = []): array
    {
        $id = 'wa-log-'.Str::random(10);
        Log::info('[WhatsApp Gateway Log]', [
            'message_id' => $id,
            'to' => $phone,
            'template' => $templateName,
            'body' => $body,
            'metadata' => $metadata,
        ]);

        return [
            'driver' => 'log',
            'channel' => 'whatsapp',
            'status' => 'logged',
            'template' => $templateName,
            'message_id' => $id,
        ];
    }
}
