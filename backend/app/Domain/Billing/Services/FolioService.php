<?php

namespace App\Domain\Billing\Services;

use App\Domain\Billing\Models\Folio;
use App\Domain\Billing\Models\FolioItem;
use App\Domain\Billing\Models\Payment;
use App\Domain\Shared\Services\AuditService;
use App\Domain\Shared\Support\HotelConfig;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FolioService
{
    public function __construct(private readonly AuditService $auditService) {}

    public function generateFolioNumber(): string
    {
        $year = now()->format('Y');
        $seq = Folio::withTrashed()->count() + 1;

        return sprintf('FOL-%s-%04d-%s', $year, $seq, strtoupper(Str::random(3)));
    }

    public function addCharge(
        Folio $folio,
        string $sourceType,
        string $description,
        int $quantity,
        float $unitPrice,
        ?User $actor = null,
        ?int $sourceId = null,
        bool $applyTaxes = true
    ): FolioItem {
        return DB::transaction(function () use ($folio, $sourceType, $description, $quantity, $unitPrice, $actor, $sourceId, $applyTaxes) {
            $lineSubtotal = round($quantity * $unitPrice, 2);
            $taxAmount = $applyTaxes ? round($lineSubtotal * HotelConfig::taxRate(), 2) : 0.0;
            $serviceAmount = $applyTaxes ? round($lineSubtotal * HotelConfig::serviceChargeRate(), 2) : 0.0;
            $totalAmount = round($lineSubtotal + $taxAmount + $serviceAmount, 2);

            $item = FolioItem::create([
                'folio_id' => $folio->id,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'description' => $description,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'tax_amount' => $taxAmount,
                'service_charge_amount' => $serviceAmount,
                'total_amount' => $totalAmount,
                'posted_by_user_id' => $actor?->id,
                'posted_at' => now(),
            ]);

            $this->recalculateTotals($folio);

            return $item;
        });
    }

    public function applyDiscount(Folio $folio, float $amount, string $reason, User $approver): FolioItem
    {
        if (! $approver->can('folios.discount')) {
            throw ValidationException::withMessages(['approver' => ['Manager approval is required to apply a discount.']]);
        }

        return DB::transaction(function () use ($folio, $amount, $reason, $approver) {
            $before = ['discount_total' => $folio->discount_total, 'balance' => $folio->balance];
            $item = FolioItem::create([
                'folio_id' => $folio->id,
                'source_type' => 'discount',
                'description' => "Manager Discount: {$reason}",
                'quantity' => 1,
                'unit_price' => -abs($amount),
                'tax_amount' => 0,
                'service_charge_amount' => 0,
                'total_amount' => -abs($amount),
                'approved_by' => $approver->id,
                'posted_by_user_id' => $approver->id,
                'posted_at' => now(),
            ]);

            $updatedFolio = $this->recalculateTotals($folio);
            $this->auditService->record(
                'discount',
                $item,
                $before,
                ['folio_id' => $folio->id, 'amount' => -abs($amount), 'discount_total' => $updatedFolio->discount_total, 'balance' => $updatedFolio->balance],
                $reason,
                $approver->id
            );

            return $item;
        });
    }

    public function voidItem(FolioItem $item, string $reason, User $approver): FolioItem
    {
        if (! $approver->can('folios.void_item')) {
            throw ValidationException::withMessages(['approver' => ['Manager approval is required to void folio charges.']]);
        }

        return DB::transaction(function () use ($item, $reason, $approver) {
            if ($item->is_voided) {
                throw ValidationException::withMessages(['item' => ['Folio line item is already voided.']]);
            }

            $before = ['is_voided' => false, 'total_amount' => $item->total_amount];
            $item->update([
                'is_voided' => true,
                'voided_by' => $approver->id,
                'void_reason' => $reason,
                'approved_by' => $approver->id,
            ]);

            $this->recalculateTotals($item->folio);
            $this->auditService->record('void', $item, $before, ['is_voided' => true], $reason, $approver->id);

            return $item->fresh();
        });
    }

    public function transferItem(FolioItem $item, Folio $targetFolio, string $reason, User $actor): array
    {
        return DB::transaction(function () use ($item, $targetFolio, $reason, $actor) {
            $sourceFolio = $item->folio;
            $before = ['folio_id' => $sourceFolio->id];

            $item->update([
                'is_voided' => true,
                'voided_by' => $actor->id,
                'void_reason' => "Transferred to {$targetFolio->folio_number}: {$reason}",
            ]);

            $transferred = FolioItem::create([
                'folio_id' => $targetFolio->id,
                'source_type' => 'transfer_in',
                'source_id' => $item->id,
                'description' => "Transfer from {$sourceFolio->folio_number}: {$item->description}",
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'tax_amount' => $item->tax_amount,
                'service_charge_amount' => $item->service_charge_amount,
                'total_amount' => $item->total_amount,
                'posted_by_user_id' => $actor->id,
                'posted_at' => now(),
            ]);

            $this->recalculateTotals($sourceFolio);
            $this->recalculateTotals($targetFolio);

            $this->auditService->record(
                'update',
                $item,
                $before,
                ['transferred_to_folio_id' => $targetFolio->id, 'new_item_id' => $transferred->id],
                $reason,
                $actor->id
            );

            return [$sourceFolio->fresh(), $targetFolio->fresh()];
        });
    }

    public function splitFolio(Folio $sourceFolio, ?string $corporateAccount, array $itemIds, User $actor): Folio
    {
        return DB::transaction(function () use ($sourceFolio, $corporateAccount, $itemIds, $actor) {
            $newFolio = Folio::create([
                'folio_number' => $this->generateFolioNumber(),
                'booking_id' => $sourceFolio->booking_id,
                'guest_id' => $sourceFolio->guest_id,
                'folio_type' => $corporateAccount ? 'corporate_city_ledger' : 'split',
                'corporate_account' => $corporateAccount,
                'status' => $corporateAccount ? 'city_ledger_open' : 'open',
                'currency' => $sourceFolio->currency,
            ]);

            $items = FolioItem::query()
                ->where('folio_id', $sourceFolio->id)
                ->whereIn('id', $itemIds)
                ->where('is_voided', false)
                ->get();

            foreach ($items as $item) {
                $this->transferItem($item, $newFolio, 'Folio split', $actor);
            }

            return $newFolio->fresh(['items']);
        });
    }

    public function recalculateTotals(Folio $folio): Folio
    {
        $activeItems = $folio->items()->where('is_voided', false)->get();

        $subtotal = 0.0;
        $taxTotal = 0.0;
        $serviceTotal = 0.0;
        $discountTotal = 0.0;

        foreach ($activeItems as $item) {
            if ($item->source_type === 'discount') {
                $discountTotal += abs((float) $item->total_amount);
            } else {
                $subtotal += (float) $item->unit_price * $item->quantity;
                $taxTotal += (float) $item->tax_amount;
                $serviceTotal += (float) $item->service_charge_amount;
            }
        }

        $totalCharges = max(0, round($subtotal + $taxTotal + $serviceTotal - $discountTotal, 2));
        $totalPaid = (float) Payment::query()
            ->where('folio_id', $folio->id)
            ->where('status', 'paid')
            ->sum('amount');

        $refunded = (float) $folio->refunds()
            ->where('status', 'processed')
            ->sum('amount');

        $netPayments = max(0, round($totalPaid - $refunded, 2));
        $balance = round($totalCharges - $netPayments, 2);

        $folio->update([
            'subtotal' => round($subtotal, 2),
            'tax_total' => round($taxTotal, 2),
            'service_charge_total' => round($serviceTotal, 2),
            'discount_total' => round($discountTotal, 2),
            'total_charges' => $totalCharges,
            'total_payments' => $netPayments,
            'balance' => $balance,
            'status' => $balance <= 0 && $totalCharges > 0 ? 'settled' : ($folio->status === 'settled' ? 'open' : $folio->status),
        ]);

        return $folio->fresh();
    }
}
