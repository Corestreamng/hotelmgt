<?php

namespace App\Domain\Billing\Contracts;

use App\Domain\Billing\Models\Payment;

interface PaymentGateway
{
    public function driverName(): string;

    public function initializePayment(Payment $payment, array $customer, array $meta = []): array;

    public function generateDynamicVirtualAccount(Payment $payment, array $customer): array;

    public function verifyTransaction(string $reference): array;

    public function verifyWebhookSignature(string $payload, ?string $signature): bool;

    public function refundTransaction(Payment $payment, float $amount, string $reason): array;
}
