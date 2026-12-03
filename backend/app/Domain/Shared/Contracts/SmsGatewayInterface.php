<?php

namespace App\Domain\Shared\Contracts;

interface SmsGatewayInterface
{
    /**
     * Dispatch an SMS message via configured provider.
     *
     * @return array{driver: string, status: string, to: string, message_id: string}
     */
    public function send(string $to, string $message, array $meta = []): array;
}
