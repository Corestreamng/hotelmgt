<?php

namespace App\Domain\Billing\Gateways;

use App\Domain\Billing\Contracts\PaymentGateway;
use App\Domain\Billing\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PaystackGateway implements PaymentGateway
{
    public function driverName(): string
    {
        return 'paystack';
    }

    public function initializePayment(Payment $payment, array $customer, array $meta = []): array
    {
        if (config('hotel.live_http')) {
            $baseUrl = rtrim((string) config('hotel.gateways.paystack.base_url'), '/');
            $res = Http::withToken((string) config('hotel.gateways.paystack.secret_key'))
                ->post("{$baseUrl}/transaction/initialize", [
                    'email' => $customer['email'],
                    'amount' => (int) round((float) $payment->amount * 100),
                    'reference' => $payment->payment_reference,
                    'currency' => $payment->currency,
                ])
                ->throw()
                ->json();

            return [
                'gateway' => 'paystack',
                'gateway_transaction_id' => $res['data']['access_code'] ?? ('PSK-'.strtoupper(Str::random(10))),
                'checkout_url' => $res['data']['authorization_url'] ?? '',
                'payment_reference' => $payment->payment_reference,
                'status' => 'initialized',
            ];
        }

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
        if (config('hotel.live_http')) {
            $baseUrl = rtrim((string) config('hotel.gateways.paystack.base_url'), '/');
            $res = Http::withToken((string) config('hotel.gateways.paystack.secret_key'))
                ->get("{$baseUrl}/transaction/verify/{$reference}")
                ->throw()
                ->json();

            return [
                'verified' => ($res['data']['status'] ?? '') === 'success',
                'gateway' => 'paystack',
                'reference' => $reference,
                'settled_at' => now()->toIso8601String(),
            ];
        }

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
