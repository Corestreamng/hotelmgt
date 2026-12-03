<?php

namespace App\Domain\Billing\Services;

use App\Domain\Billing\Gateways\PaymentGatewayManager;
use App\Domain\Billing\Models\Folio;
use App\Domain\Billing\Models\Payment;
use App\Domain\Billing\Models\Refund;
use App\Domain\Shared\Services\AuditService;
use App\Domain\Shared\Services\NotificationService;
use App\Domain\Shared\Support\HotelConfig;
use App\Jobs\SendGuestCommunicationJob;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        private readonly PaymentGatewayManager $gatewayManager,
        private readonly FolioService $folioService,
        private readonly ReceiptService $receiptService,
        private readonly AuditService $auditService,
        private readonly NotificationService $notifications
    ) {}

    public function initiatePayment(Folio $folio, array $payload, ?User $actor = null): array
    {
        $method = $payload['method'] ?? '';
        if (! in_array($method, Payment::ALLOWED_METHODS, true)) {
            throw ValidationException::withMessages([
                'method' => ['Cash payments are strictly prohibited. Use card_online, card_pos, bank_transfer, or gateway_link.'],
            ]);
        }

        $idempotencyKey = $payload['idempotency_key'] ?? ('IDEMP-'.Str::uuid());
        $existing = Payment::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return [
                'payment' => $existing->load('receipt'),
                'gateway_data' => $existing->gateway_payload,
                'idempotent_replay' => true,
            ];
        }

        return DB::transaction(function () use ($folio, $payload, $actor, $method, $idempotencyKey) {
            // Acquire exclusive lock on parent folio first to prevent MySQL InnoDB FK S->X deadlocks under concurrency.
            $folio = Folio::where('id', $folio->id)->lockForUpdate()->firstOrFail();
            $amount = round((float) ($payload['amount'] ?? $folio->balance), 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => ['Payment amount must be greater than zero.']]);
            }

            $gatewayName = match ($method) {
                'card_pos' => 'pos_terminal',
                default => $payload['gateway'] ?? config('hotel.default_gateway', 'monnify'),
            };

            $paymentReference = 'PAY-'.now()->format('Ymd').'-'.strtoupper(Str::random(8));
            $payment = Payment::create([
                'folio_id' => $folio->id,
                'booking_id' => $folio->booking_id,
                'payment_reference' => $paymentReference,
                'idempotency_key' => $idempotencyKey,
                'gateway' => $gatewayName,
                'method' => $method,
                'amount' => $amount,
                'currency' => $folio->currency,
                'status' => 'pending',
                'cashier_user_id' => $actor?->id,
            ]);

            $gatewayData = [];
            $customer = [
                'name' => $folio->guest->full_name,
                'email' => $folio->guest->email,
            ];

            if ($method === 'bank_transfer') {
                $driver = $this->gatewayManager->driver(
                    in_array($gatewayName, ['monnify', 'paystack', 'flutterwave'], true) ? $gatewayName : 'monnify'
                );
                $va = $driver->generateDynamicVirtualAccount($payment, $customer);
                $payment->update([
                    'status' => 'awaiting_verification',
                    'virtual_account_number' => $va['account_number'],
                    'virtual_account_bank' => $va['bank_name'],
                    'virtual_account_reference' => $va['reference'],
                    'gateway_payload' => $va,
                ]);
                $gatewayData = $va;
            } elseif (in_array($method, ['card_online', 'gateway_link'], true)) {
                $driver = $this->gatewayManager->driver($gatewayName);
                $init = $driver->initializePayment($payment, $customer);
                $payment->update([
                    'gateway_transaction_id' => $init['gateway_transaction_id'],
                    'gateway_payload' => $init,
                ]);
                $gatewayData = $init;

                if ($payload['complete_immediately'] ?? false) {
                    $payment = $this->markAsPaid($payment, $actor, 'Online card authorization captured');
                }
            } elseif ($method === 'card_pos') {
                $payment->update([
                    'gateway_transaction_id' => $payload['pos_terminal_ref'] ?? ('POS-'.strtoupper(Str::random(8))),
                    'gateway_payload' => [
                        'terminal_id' => $payload['terminal_id'] ?? 'POS-DESK-01',
                        'rrn' => $payload['pos_terminal_ref'] ?? strtoupper(Str::random(12)),
                    ],
                ]);
                $payment = $this->markAsPaid($payment, $actor, 'POS terminal card settlement confirmed');
            }

            return [
                'payment' => $payment->fresh(['receipt', 'folio']),
                'gateway_data' => $gatewayData,
                'idempotent_replay' => false,
            ];
        }, 5);
    }

    public function markAsPaid(Payment $payment, ?User $verifier = null, ?string $notes = null, ?string $managerReason = null): Payment
    {
        return DB::transaction(function () use ($payment, $verifier, $notes, $managerReason) {
            Folio::where('id', $payment->folio_id)->lockForUpdate()->first();
            $payment = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->status === 'paid') {
                return $payment->load('receipt');
            }

            if ($payment->method === 'bank_transfer' && $managerReason && (! $verifier || ! $verifier->can('payments.verify_transfer'))) {
                throw ValidationException::withMessages([
                    'verifier' => ['Bank transfer approval requires accountant or manager permission.'],
                ]);
            }

            $before = ['status' => $payment->status];
            $payment->update([
                'status' => 'paid',
                'verified_by_user_id' => $verifier?->id,
                'verified_at' => now(),
                'verification_notes' => $notes,
                'manager_approved_by' => $managerReason ? $verifier?->id : null,
                'manager_approval_reason' => $managerReason,
                'paid_at' => now(),
            ]);

            $folio = $this->folioService->recalculateTotals($payment->folio);

            if ($payment->booking && $payment->booking->status === 'pending_payment') {
                $payment->booking->update(['status' => 'confirmed']);
            }

            $receipt = $this->receiptService->issueForPayment($payment, $verifier);

            $this->auditService->record(
                'update',
                $payment,
                $before,
                ['status' => 'paid', 'receipt_number' => $receipt->receipt_number],
                $managerReason ?? $notes ?? 'Payment verified and settled',
                $verifier?->id
            );

            if ($payment->booking?->guest?->user) {
                $this->notifications->send(
                    $payment->booking->guest->user,
                    'payment',
                    "Payment Confirmed — {$receipt->receipt_number}",
                    "Received {$payment->currency} ".number_format((float) $payment->amount, 2)." via {$payment->method}. Folio balance: {$folio->currency} ".number_format((float) $folio->balance, 2).'.',
                    "/guest/stays/{$payment->booking->uuid}"
                );
            }

            if ($payment->booking?->guest) {
                $guest = $payment->booking->guest;
                SendGuestCommunicationJob::dispatch(
                    $guest->user_id,
                    'receipt',
                    $guest->email,
                    $guest->phone,
                    "Payment Receipt {$receipt->receipt_number}",
                    "Dear {$guest->first_name},\n\nWe confirm receipt of {$payment->currency} ".number_format((float) $payment->amount, 2).' via '.str_replace('_', ' ', $payment->method)." (Ref: {$payment->payment_reference}).\nAttached is your sequential receipt {$receipt->receipt_number}.",
                    HotelConfig::propertyName().": Receipt {$receipt->receipt_number} issued for {$payment->currency} ".number_format((float) $payment->amount, 0).'.',
                    'View Stay & Receipts',
                    url("/guest/stays/{$payment->booking->uuid}"),
                    $receipt->pdf_path,
                    "{$receipt->receipt_number}.pdf"
                );
            }

            return $payment->fresh(['receipt', 'folio']);
        }, 5);
    }

    public function verifyBankTransfer(Payment $payment, User $verifier, bool $useGatewayCheck, ?string $managerReason = null): Payment
    {
        if (! $verifier->can('payments.verify_transfer')) {
            throw ValidationException::withMessages(['verifier' => ['Only finance or management can verify bank transfers.']]);
        }

        if ($useGatewayCheck) {
            $gatewayName = in_array($payment->gateway, ['monnify', 'paystack', 'flutterwave'], true) ? $payment->gateway : 'monnify';
            $result = $this->gatewayManager->driver($gatewayName)->verifyTransaction($payment->payment_reference);
            if (! ($result['verified'] ?? false)) {
                throw ValidationException::withMessages(['payment' => ['Gateway verification could not confirm funds yet.']]);
            }

            return $this->markAsPaid($payment, $verifier, 'Verified against gateway bank transfer settlement');
        }

        if (empty(trim((string) $managerReason))) {
            throw ValidationException::withMessages(['reason' => ['A recorded manager approval reason is required for manual transfer verification.']]);
        }

        return $this->markAsPaid($payment, $verifier, 'Manual bank-statement reconciliation', $managerReason);
    }

    public function processRefund(Payment $payment, float $amount, string $reason, User $approver): Refund
    {
        if (! $approver->can('payments.refund')) {
            throw ValidationException::withMessages(['approver' => ['Manager approval is required to issue refunds.']]);
        }

        if ($amount <= 0 || $amount > (float) $payment->amount) {
            throw ValidationException::withMessages(['amount' => ['Refund amount must not exceed original payment.']]);
        }

        return DB::transaction(function () use ($payment, $amount, $reason, $approver) {
            $before = ['payment_status' => $payment->status, 'folio_total_payments' => $payment->folio->total_payments];
            $gatewayRef = 'REF-'.strtoupper(Str::random(10));
            if (in_array($payment->gateway, ['monnify', 'paystack', 'flutterwave'], true)) {
                $res = $this->gatewayManager->driver($payment->gateway)->refundTransaction($payment, $amount, $reason);
                $gatewayRef = $res['refund_reference'] ?? $gatewayRef;
            }

            $refund = Refund::create([
                'payment_id' => $payment->id,
                'folio_id' => $payment->folio_id,
                'amount' => $amount,
                'currency' => $payment->currency,
                'reason' => $reason,
                'status' => 'processed',
                'requested_by_user_id' => $approver->id,
                'approved_by_user_id' => $approver->id,
                'gateway_refund_reference' => $gatewayRef,
                'processed_at' => now(),
            ]);

            if ($amount >= (float) $payment->amount) {
                $payment->update(['status' => 'refunded']);
            }

            $updatedFolio = $this->folioService->recalculateTotals($payment->folio);
            $this->auditService->record(
                'refund',
                $refund,
                $before,
                ['payment_status' => $payment->fresh()->status, 'folio_total_payments' => $updatedFolio->total_payments, 'amount' => $amount, 'gateway_refund_reference' => $gatewayRef],
                $reason,
                $approver->id
            );

            return $refund;
        });
    }
}
