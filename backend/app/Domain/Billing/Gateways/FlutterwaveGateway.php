<?php

namespace App\Domain\Billing\Gateways;

use App\Domain\Billing\Contracts\PaymentGateway;
use App\Domain\Billing\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class FlutterwaveGateway implements PaymentGateway
{
    public function driverName(): string
    {
        return 'flutterwave';
    }

    public function initializePayment(Payment $payment, array $customer, array $meta = []): array
    {
        if (config('hotel.live_http')) {
            $baseUrl = rtrim((string) config('hotel.gateways.flutterwave.base_url'), '/');
            $res = Http::withToken((string) config('hotel.gateways.flutterwave.secret_key'))
                ->post("{$baseUrl}/payments", [
                    'tx_ref' => $payment->payment_reference,
                    'amount' => (float) $payment->amount,
                    'currency' => $payment->currency,
                    'customer' => [
                        'email' => $customer['email'],
                        'name' => $customer['name'] ?? 'Guest',
                    ],
                ])
                ->throw()
                ->json();

            return [
                'gateway' => 'flutterwave',
                'gateway_transaction_id' => $payment->payment_reference,
                'checkout_url' => $res['data']['link'] ?? '',
                'payment_reference' => $payment->payment_reference,
                'status' => 'initialized',
            ];
        }

        $txRef = 'FLW-'.strtoupper(Str::random(12));

        return [
            'gateway' => 'flutterwave',
            'gateway_transaction_id' => $txRef,
            'checkout_url' => config('app.url')."/api/v1/payments/checkout-simulate/{$payment->uuid}?driver=flutterwave&ref={$txRef}",
            'payment_reference' => $payment->payment_reference,
            'status' => 'initialized',
        ];
    }

    public function generateDynamicVirtualAccount(Payment $payment, array $customer): array
    {
        $seed = abs(crc32('FLW'.$payment->payment_reference));
        $accountNumber = '72'.str_pad((string) ($seed % 100000000), 8, '0', STR_PAD_LEFT);

        return [
            'gateway' => 'flutterwave',
            'account_number' => $accountNumber,
            'bank_name' => 'Providus Bank (Flutterwave VA)',
            'account_name' => 'MAISON AURELIA / '.strtoupper($customer['name'] ?? 'GUEST'),
            'reference' => 'FLW-VA-'.$payment->payment_reference,
            'expires_at' => now()->addHours(2)->toIso8601String(),
        ];
    }

    public function verifyTransaction(string $reference): array
    {
        if (config('hotel.live_http')) {
            $baseUrl = rtrim((string) config('hotel.gateways.flutterwave.base_url'), '/');
            $res = Http::withToken((string) config('hotel.gateways.flutterwave.secret_key'))
                ->get("{$baseUrl}/transactions/verify_by_reference", ['tx_ref' => $reference])
                ->throw()
                ->json();

            return [
                'verified' => ($res['data']['status'] ?? '') === 'successful',
                'gateway' => 'flutterwave',
                'reference' => $reference,
                'settled_at' => now()->toIso8601String(),
            ];
        }

        return [
            'verified' => true,
            'gateway' => 'flutterwave',
            'reference' => $reference,
            'settled_at' => now()->toIso8601String(),
        ];
    }

    public function verifyWebhookSignature(string $payload, ?string $signature): bool
    {
        if (! $signature) {
            return false;
        }
        $secret = (string) config('hotel.gateways.flutterwave.webhook_hash');

        return hash_equals($secret, $signature);
    }

    public function refundTransaction(Payment $payment, float $amount, string $reason): array
    {
        return [
            'status' => 'processed',
            'gateway' => 'flutterwave',
            'refund_reference' => 'FLW-REF-'.strtoupper(Str::random(10)),
            'amount' => $amount,
            'reason' => $reason,
        ];
    }
}
