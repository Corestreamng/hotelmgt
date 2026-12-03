<?php

namespace App\Domain\Housekeeping\Services;

use App\Domain\Housekeeping\Models\InventoryItem;
use App\Domain\Housekeeping\Models\PurchaseOrder;
use App\Domain\Shared\Services\AuditService;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function __construct(private readonly AuditService $auditService) {}

    public function adjustStock(InventoryItem $item, float $delta, string $reason, User $actor): InventoryItem
    {
        $before = ['current_stock' => $item->current_stock];
        $newStock = max(0, round((float) $item->current_stock + $delta, 2));
        $item->update([
            'current_stock' => $newStock,
            'last_restocked_at' => $delta > 0 ? now() : $item->last_restocked_at,
        ]);
        $this->auditService->record('update', $item, $before, ['current_stock' => $newStock], $reason, $actor->id);

        return $item->fresh();
    }

    public function createPurchaseOrder(array $data, User $actor): PurchaseOrder
    {
        return DB::transaction(function () use ($data, $actor) {
            $total = collect($data['items'])->sum(fn ($line) => ((float) $line['quantity']) * ((float) $line['unit_cost']));
            $po = PurchaseOrder::create([
                'po_number' => 'PO-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
                'supplier_name' => $data['supplier_name'],
                'supplier_email' => $data['supplier_email'] ?? null,
                'department' => $data['department'],
                'status' => 'submitted',
                'items' => $data['items'],
                'total_amount' => round($total, 2),
                'requested_by_user_id' => $actor->id,
                'expected_date' => $data['expected_date'] ?? now()->addDays(3)->toDateString(),
            ]);
            $this->auditService->record('create', $po, null, ['po_number' => $po->po_number, 'total_amount' => $po->total_amount], 'Purchase order created', $actor->id);

            return $po;
        });
    }

    public function receivePurchaseOrder(PurchaseOrder $po, User $actor): PurchaseOrder
    {
        if (! $actor->can('inventory.approve_po') && ! $actor->can('inventory.manage')) {
            throw ValidationException::withMessages(['actor' => ['Insufficient permissions to receive purchase order.']]);
        }

        return DB::transaction(function () use ($po, $actor) {
            $po->update([
                'status' => 'received',
                'approved_by_user_id' => $po->approved_by_user_id ?? $actor->id,
                'received_at' => now(),
            ]);

            foreach ($po->items as $line) {
                if (! empty($line['inventory_item_id'])) {
                    $item = InventoryItem::find($line['inventory_item_id']);
                    if ($item) {
                        $this->adjustStock($item, (float) $line['quantity'], "PO {$po->po_number} received", $actor);
                    }
                }
            }

            $this->auditService->record('update', $po, ['status' => 'submitted'], ['status' => 'received'], 'PO received into stock', $actor->id);

            return $po->fresh();
        });
    }
}
