<?php

namespace App\Domain\Billing\Gateways;

use App\Domain\Billing\Contracts\PaymentGateway;
use App\Domain\Billing\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MonnifyGateway implements PaymentGateway
{
    public function driverName(): string
    {
        return 'monnify';
    }

    public function initializePayment(Payment $payment, array $customer, array $meta = []): array
    {
        if (config('hotel.live_http')) {
            $baseUrl = rtrim((string) config('hotel.gateways.monnify.base_url'), '/');
            $auth = base64_encode(config('hotel.gateways.monnify.api_key').':'.config('hotel.gateways.monnify.secret_key'));
            $loginRes = Http::withHeaders(['Authorization' => "Basic {$auth}"])
                ->post("{$baseUrl}/api/v1/auth/login")
                ->throw()
                ->json();

            $token = $loginRes['responseBody']['accessToken'] ?? '';
            $initRes = Http::withToken($token)
                ->post("{$baseUrl}/api/v1/merchant/transactions/init-payment", [
                    'amount' => (float) $payment->amount,
                    'customerName' => $customer['name'] ?? 'Guest',
                    'customerEmail' => $customer['email'],
                    'paymentReference' => $payment->payment_reference,
                    'paymentDescription' => 'Maison Aurelia Stay Settlement',
                    'currencyCode' => $payment->currency,
                    'contractCode' => config('hotel.gateways.monnify.contract_code'),
                ])
                ->throw()
                ->json();

            return [
                'gateway' => 'monnify',
                'gateway_transaction_id' => $initRes['responseBody']['transactionReference'] ?? ('MNFY-'.strtoupper(Str::random(10))),
                'checkout_url' => $initRes['responseBody']['checkoutUrl'] ?? '',
                'payment_reference' => $payment->payment_reference,
                'status' => 'initialized',
            ];
        }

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
        if (config('hotel.live_http')) {
            $baseUrl = rtrim((string) config('hotel.gateways.monnify.base_url'), '/');
            $auth = base64_encode(config('hotel.gateways.monnify.api_key').':'.config('hotel.gateways.monnify.secret_key'));
            $loginRes = Http::withHeaders(['Authorization' => "Basic {$auth}"])
                ->post("{$baseUrl}/api/v1/auth/login")
                ->throw()
                ->json();

            $token = $loginRes['responseBody']['accessToken'] ?? '';
            $res = Http::withToken($token)
                ->post("{$baseUrl}/api/v1/bank-transfer/reserved-accounts", [
                    'accountReference' => 'VA-'.$payment->payment_reference,
                    'accountName' => 'MAISON AURELIA / '.strtoupper($customer['name'] ?? 'GUEST'),
                    'currencyCode' => $payment->currency,
                    'contractCode' => config('hotel.gateways.monnify.contract_code'),
                    'customerEmail' => $customer['email'],
                ])
                ->throw()
                ->json();

            $body = $res['responseBody'] ?? [];

            return [
                'gateway' => 'monnify',
                'account_number' => $body['accounts'][0]['accountNumber'] ?? '9900000001',
                'bank_name' => $body['accounts'][0]['bankName'] ?? 'Wema Bank',
                'account_name' => $body['accountName'] ?? 'MAISON AURELIA',
                'reference' => $body['accountReference'] ?? ('VA-'.$payment->payment_reference),
                'expires_at' => now()->addHours(2)->toIso8601String(),
            ];
        }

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
        if (config('hotel.live_http')) {
            $baseUrl = rtrim((string) config('hotel.gateways.monnify.base_url'), '/');
            $auth = base64_encode(config('hotel.gateways.monnify.api_key').':'.config('hotel.gateways.monnify.secret_key'));
            $loginRes = Http::withHeaders(['Authorization' => "Basic {$auth}"])
                ->post("{$baseUrl}/api/v1/auth/login")
                ->throw()
                ->json();
            $token = $loginRes['responseBody']['accessToken'] ?? '';
            $res = Http::withToken($token)
                ->get("{$baseUrl}/api/v1/merchant/transactions/query", ['paymentReference' => $reference])
                ->throw()
                ->json();

            return [
                'verified' => ($res['responseBody']['paymentStatus'] ?? '') === 'PAID',
                'gateway' => 'monnify',
                'reference' => $reference,
                'settled_at' => now()->toIso8601String(),
            ];
        }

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
