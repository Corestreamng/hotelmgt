<?php

namespace App\Domain\Billing\Gateways;

use App\Domain\Billing\Contracts\PaymentGateway;
use App\Domain\Billing\Models\Payment;
use Illuminate\Support\Str;

class MonnifyGateway implements PaymentGateway
{
    public function driverName(): string
    {
        return 'monnify';
    }

    public function initializePayment(Payment $payment, array $customer, array $meta = []): array
    {
        $txRef = 'MNFY-'.strtoupper(Str::random(12));

        return [
            'gateway' => 'monnify',
            'gateway_transaction_id' => $txRef,
            'checkout_url' => config('app.url')."/api/v1/payments/checkout-simulate/{$payment->uuid}?driver=monnify&ref={$txRef}",
            'payment_reference' => $payment->payment_reference,
            'contract_code' => config('hotel.gateways.monnify.contract_code'),
            'status' => 'initialized',
        ];
    }

    public function generateDynamicVirtualAccount(Payment $payment, array $customer): array
    {
        $seed = abs(crc32($payment->payment_reference));
        $accountNumber = '99'.str_pad((string) ($seed % 100000000), 8, '0', STR_PAD_LEFT);

        return [
            'gateway' => 'monnify',
            'account_number' => $accountNumber,
            'bank_name' => 'Wema Bank (Monnify Dynamic VA)',
            'account_name' => 'MAISON AURELIA / '.strtoupper($customer['name'] ?? 'GUEST'),
            'reference' => 'VA-'.$payment->payment_reference,
            'expires_at' => now()->addHours(2)->toIso8601String(),
        ];
    }

    public function verifyTransaction(string $reference): array
    {
        return [
            'verified' => true,
            'gateway' => 'monnify',
            'reference' => $reference,
            'settled_at' => now()->toIso8601String(),
        ];
    }

    public function verifyWebhookSignature(string $payload, ?string $signature): bool
    {
        if (! $signature) {
            return false;
        }
        $secret = (string) config('hotel.gateways.monnify.webhook_secret');
        $computed = hash_hmac('sha512', $payload, $secret);

        return hash_equals($computed, $signature);
    }

    public function refundTransaction(Payment $payment, float $amount, string $reason): array
    {
        return [
            'status' => 'processed',
            'gateway' => 'monnify',
            'refund_reference' => 'MNFY-REF-'.strtoupper(Str::random(10)),
            'amount' => $amount,
            'reason' => $reason,
        ];
    }
}
