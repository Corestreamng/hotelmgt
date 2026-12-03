<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Billing\Gateways\PaymentGatewayManager;
use App\Domain\Billing\Models\Folio;
use App\Domain\Billing\Models\FolioItem;
use App\Domain\Billing\Models\Payment;
use App\Domain\Billing\Models\Receipt;
use App\Domain\Billing\Services\FolioService;
use App\Domain\Billing\Services\PaymentService;
use App\Domain\Billing\Services\ReceiptService;
use App\Domain\Shared\Http\ApiResponse;
use App\Domain\Shared\Services\AuditService;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentInitiateRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class BillingController extends Controller
{
    public function __construct(
        private readonly FolioService $folioService,
        private readonly PaymentService $paymentService,
        private readonly ReceiptService $receiptService,
        private readonly PaymentGatewayManager $gatewayManager,
        private readonly AuditService $auditService
    ) {}

    public function showFolio(string $uuid): JsonResponse
    {
        $folio = Folio::with(['booking.guest', 'items', 'payments.receipt', 'receipts', 'refunds'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        Gate::authorize('view', $folio);

        return ApiResponse::success($folio);
    }

    public function addCharge(string $uuid, Request $request): JsonResponse
    {
        $folio = Folio::where('uuid', $uuid)->firstOrFail();
        Gate::authorize('charge', $folio);

        $validated = $request->validate([
            'source_type' => ['required', 'in:room_charge,breakfast,airport_pickup,restaurant,bar,room_service,spa,event,minibar,laundry,late_checkout,early_checkin'],
            'description' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'unit_price' => ['required', 'numeric', 'min:0.01'],
        ]);

        $item = $this->folioService->addCharge(
            $folio,
            $validated['source_type'],
            $validated['description'],
            (int) $validated['quantity'],
            (float) $validated['unit_price'],
            $request->user()
        );

        return ApiResponse::success($folio->fresh('items'), 'Charge posted to folio.', 201);
    }

    public function applyDiscount(string $uuid, Request $request): JsonResponse
    {
        $folio = Folio::where('uuid', $uuid)->firstOrFail();
        Gate::authorize('applyDiscount', $folio);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $this->folioService->applyDiscount($folio, (float) $validated['amount'], $validated['reason'], $request->user());

        return ApiResponse::success($folio->fresh('items'), 'Manager discount applied.');
    }

    public function voidItem(string $uuid, string $itemUuid, Request $request): JsonResponse
    {
        $folio = Folio::where('uuid', $uuid)->firstOrFail();
        Gate::authorize('voidItem', $folio);

        $item = FolioItem::where('folio_id', $folio->id)->where('uuid', $itemUuid)->firstOrFail();
        $validated = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        $this->folioService->voidItem($item, $validated['reason'], $request->user());

        return ApiResponse::success($folio->fresh('items'), 'Charge voided.');
    }

    public function splitFolio(string $uuid, Request $request): JsonResponse
    {
        $folio = Folio::where('uuid', $uuid)->firstOrFail();
        Gate::authorize('transfer', $folio);

        $validated = $request->validate([
            'corporate_account' => ['nullable', 'string', 'max:160'],
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer'],
        ]);

        $newFolio = $this->folioService->splitFolio(
            $folio,
            $validated['corporate_account'] ?? null,
            $validated['item_ids'],
            $request->user()
        );

        return ApiResponse::success($newFolio, 'Split folio created.', 201);
    }

    public function initiatePayment(string $uuid, PaymentInitiateRequest $request): JsonResponse
    {
        $folio = Folio::where('uuid', $uuid)->firstOrFail();
        Gate::authorize('pay', $folio);

        $result = $this->paymentService->initiatePayment($folio, $request->validated(), $request->user());

        return ApiResponse::success($result, 'Cashless payment initiated.');
    }

    public function pendingTransfers(Request $request): JsonResponse
    {
        if (! $request->user()->can('payments.verify_transfer') && ! $request->user()->can('folios.view_any')) {
            abort(403);
        }

        $payments = Payment::with(['folio.booking.guest', 'receipt'])
            ->where('method', 'bank_transfer')
            ->orderByDesc('created_at')
            ->paginate(25);

        return ApiResponse::success($payments);
    }

    public function verifyTransfer(string $uuid, Request $request): JsonResponse
    {
        $payment = Payment::where('uuid', $uuid)->firstOrFail();
        $validated = $request->validate([
            'use_gateway_check' => ['required', 'boolean'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $verified = $this->paymentService->verifyBankTransfer(
            $payment,
            $request->user(),
            (bool) $validated['use_gateway_check'],
            $validated['reason'] ?? null
        );

        return ApiResponse::success($verified, 'Bank transfer verified and receipt issued.');
    }

    public function refundPayment(string $uuid, Request $request): JsonResponse
    {
        if (! $request->user()->can('payments.refund')) {
            abort(403, 'Manager approval is required to issue refunds.');
        }

        $payment = Payment::where('uuid', $uuid)->firstOrFail();
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $refund = $this->paymentService->processRefund(
            $payment,
            (float) $validated['amount'],
            $validated['reason'],
            $request->user()
        );

        return ApiResponse::success($refund, 'Refund processed and logged.');
    }

    public function downloadReceiptPdf(string $uuid, Request $request): Response
    {
        $receipt = Receipt::where('uuid', $uuid)->firstOrFail();
        Gate::authorize('view', $receipt);

        $isDuplicate = $request->boolean('reprint', false) || $receipt->print_count > 1;
        if ($request->boolean('reprint', false)) {
            $receipt = $this->receiptService->markReprint($receipt, $request->user());
            $isDuplicate = true;
        }

        $bytes = $this->receiptService->renderPdfBytes($receipt, $isDuplicate);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$receipt->receipt_number}.pdf\"",
        ]);
    }

    public function webhook(string $driver, Request $request): JsonResponse
    {
        $gateway = $this->gatewayManager->driver($driver);
        $rawBody = $request->getContent();
        $signature = $request->header('monnify-signature')
            ?? $request->header('x-paystack-signature')
            ?? $request->header('verif-hash');

        $ref = $request->input('eventData.paymentReference')
            ?? $request->input('data.tx_ref')
            ?? $request->input('data.reference')
            ?? $request->input('payment_reference');

        if (! $gateway->verifyWebhookSignature($rawBody, $signature)) {
            $this->auditService->record(
                'webhook_rejected',
                'Webhook',
                null,
                ['driver' => $driver, 'payment_reference' => $ref],
                'Invalid webhook signature rejected'
            );

            return ApiResponse::error('Invalid webhook signature.', 401);
        }

        $signatureHash = hash('sha256', $driver.'|'.$signature.'|'.$rawBody);
        $alreadyProcessed = DB::table('webhook_events')->where('signature_hash', $signatureHash)->exists();

        if ($alreadyProcessed) {
            $this->auditService->record(
                'webhook_replay_rejected',
                'Webhook',
                null,
                ['driver' => $driver, 'payment_reference' => $ref, 'signature_hash' => $signatureHash],
                'Replayed webhook rejected'
            );

            return ApiResponse::error('Webhook payload already processed (replay rejected).', 409);
        }

        if ($ref) {
            $payment = Payment::where('payment_reference', $ref)->first();
            if ($payment) {
                if ($payment->status === 'paid') {
                    $this->auditService->record(
                        'webhook_replay_rejected',
                        $payment,
                        ['status' => 'paid'],
                        ['driver' => $driver, 'payment_reference' => $ref],
                        'Webhook replay on already-settled payment rejected'
                    );

                    return ApiResponse::error('Payment already settled (replay rejected).', 409);
                }

                $this->paymentService->markAsPaid($payment, null, "Verified via {$driver} webhook");
            }
        }

        DB::table('webhook_events')->insert([
            'driver' => $driver,
            'signature_hash' => $signatureHash,
            'payment_reference' => $ref,
            'status' => 'processed',
            'processed_at' => now(),
        ]);

        return ApiResponse::success(['received' => true, 'reference' => $ref]);
    }
}
