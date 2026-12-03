<?php

namespace App\Domain\Billing\Services;

use App\Domain\Billing\Models\Payment;
use App\Domain\Billing\Models\Receipt;
use App\Domain\Shared\Services\AuditService;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReceiptService
{
    public function __construct(private readonly AuditService $auditService) {}

    public function issueForPayment(Payment $payment, ?User $actor = null): Receipt
    {
        if ($payment->receipt) {
            return $payment->receipt;
        }

        return DB::transaction(function () use ($payment, $actor) {
            $folio = $payment->folio->load('items');
            $booking = $payment->booking->load('guest');

            $year = now()->format('Y');
            $seqName = "receipts_{$year}";
            $row = DB::table('sequences')->where('name', $seqName)->lockForUpdate()->first();
            if (! $row) {
                $existingMax = Receipt::withTrashed()->count();
                DB::table('sequences')->insertOrIgnore([
                    'name' => $seqName,
                    'current_value' => $existingMax,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $row = DB::table('sequences')->where('name', $seqName)->lockForUpdate()->first();
            }

            $nextSeq = ((int) $row->current_value) + 1;
            DB::table('sequences')->where('name', $seqName)->update([
                'current_value' => $nextSeq,
                'updated_at' => now(),
            ]);

            $receiptNumber = sprintf('REC-%s-%05d', $year, $nextSeq);

            $issuedAt = now();
            $hashPayload = implode('|', [
                $receiptNumber,
                $payment->payment_reference,
                number_format((float) $payment->amount, 2, '.', ''),
                $payment->currency,
                $issuedAt->toIso8601String(),
            ]);
            $verificationHash = hash_hmac('sha256', $hashPayload, (string) config('app.key'));

            $receipt = Receipt::create([
                'receipt_number' => $receiptNumber,
                'payment_id' => $payment->id,
                'folio_id' => $folio->id,
                'booking_id' => $booking->id,
                'issued_by_user_id' => $actor?->id ?? $payment->cashier_user_id,
                'subtotal' => $folio->subtotal,
                'tax_amount' => $folio->tax_total,
                'service_charge_amount' => $folio->service_charge_total,
                'total_paid' => $payment->amount,
                'currency' => $payment->currency,
                'payment_method' => $payment->method,
                'payment_reference' => $payment->payment_reference,
                'verification_hash' => $verificationHash,
                'print_count' => 1,
                'issued_at' => $issuedAt,
            ]);

            $pdfPath = $this->renderAndStorePdf($receipt, false);
            $receipt->update(['pdf_path' => $pdfPath]);

            $this->auditService->record(
                'create',
                $receipt,
                null,
                ['receipt_number' => $receiptNumber, 'total_paid' => $payment->amount],
                'Receipt issued on payment confirmation',
                $actor?->id
            );

            return $receipt->fresh();
        }, 5);
    }

    public function renderPdfBytes(Receipt $receipt, bool $isDuplicate = false): string
    {
        $receipt->loadMissing(['payment', 'folio.items', 'booking.guest', 'issuedBy']);

        return Pdf::loadView('pdfs.receipt', [
            'receipt' => $receipt,
            'payment' => $receipt->payment,
            'folio' => $receipt->folio,
            'booking' => $receipt->booking,
            'isDuplicate' => $isDuplicate,
        ])->output();
    }

    public function markReprint(Receipt $receipt, User $actor): Receipt
    {
        $before = ['print_count' => $receipt->print_count];
        $receipt->increment('print_count');
        $receipt->update([
            'last_reprinted_at' => now(),
            'last_reprinted_by_user_id' => $actor->id,
        ]);

        $this->auditService->record(
            'reprint',
            $receipt,
            $before,
            ['print_count' => $receipt->print_count, 'duplicate_copy' => true],
            "Duplicate receipt copy #{$receipt->print_count} generated",
            $actor->id
        );

        return $receipt->fresh();
    }

    private function renderAndStorePdf(Receipt $receipt, bool $isDuplicate): string
    {
        $path = "receipts/{$receipt->receipt_number}.pdf";
        $disk = config('filesystems.default', 'local');
        Storage::disk($disk)->put($path, $this->renderPdfBytes($receipt, $isDuplicate));

        return $path;
    }
}
