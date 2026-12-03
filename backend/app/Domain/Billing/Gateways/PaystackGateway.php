<?php

namespace App\Domain\Billing\Gateways;

use App\Domain\Billing\Contracts\PaymentGateway;
use App\Domain\Billing\Models\Payment;
use Illuminate\Support\Str;

class PaystackGateway implements PaymentGateway
{
    public function driverName(): string
    {
        return 'paystack';
    }

    public function initializePayment(Payment $payment, array $customer, array $meta = []): array
    {
        $txRef = 'PSK-'.strtoupper(Str::random(12));

        return [
            'gateway' => 'paystack',
            'gateway_transaction_id' => $txRef,
            'checkout_url' => config('app.url')."/api/v1/payments/checkout-simulate/{$payment->uuid}?driver=paystack&ref={$txRef}",
            'payment_reference' => $payment->payment_reference,
            'status' => 'initialized',
        ];
    }

    public function generateDynamicVirtualAccount(Payment $payment, array $customer): array
    {
        $seed = abs(crc32('PSK'.$payment->payment_reference));
        $accountNumber = '48'.str_pad((string) ($seed % 100000000), 8, '0', STR_PAD_LEFT);

        return [
            'gateway' => 'paystack',
            'account_number' => $accountNumber,
            'bank_name' => 'Titan Paystack Bank',
            'account_name' => 'MAISON AURELIA / '.strtoupper($customer['name'] ?? 'GUEST'),
            'reference' => 'PSK-VA-'.$payment->payment_reference,
            'expires_at' => now()->addHours(2)->toIso8601String(),
        ];
    }

    public function verifyTransaction(string $reference): array
    {
        return [
            'verified' => true,
            'gateway' => 'paystack',
            'reference' => $reference,
            'settled_at' => now()->toIso8601String(),
        ];
    }

    public function verifyWebhookSignature(string $payload, ?string $signature): bool
    {
        if (! $signature) {
            return false;
        }
        $secret = (string) config('hotel.gateways.paystack.webhook_secret');
        $computed = hash_hmac('sha512', $payload, $secret);

        return hash_equals($computed, $signature);
    }

    public function refundTransaction(Payment $payment, float $amount, string $reason): array
    {
        return [
            'status' => 'processed',
            'gateway' => 'paystack',
            'refund_reference' => 'PSK-REF-'.strtoupper(Str::random(10)),
            'amount' => $amount,
            'reason' => $reason,
        ];
    }
}
