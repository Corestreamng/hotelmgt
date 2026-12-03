<?php

namespace App\Domain\Shared\Contracts;

interface WhatsAppGatewayInterface
{
    public function sendTemplate(string $phone, string $templateName, string $body, array $metadata = []): array;
}
