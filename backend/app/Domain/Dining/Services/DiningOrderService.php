<?php

namespace App\Domain\Dining\Services;

use App\Domain\Billing\Services\FolioService;
use App\Domain\Dining\Models\MenuItem;
use App\Domain\Dining\Models\Order;
use App\Domain\Dining\Models\OrderItem;
use App\Domain\Dining\Models\Outlet;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Shared\Services\AuditService;
use App\Domain\Shared\Services\NotificationService;
use App\Events\ServiceQueueUpdated;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DiningOrderService
{
    public function __construct(
        private readonly FolioService $folioService,
        private readonly AuditService $auditService,
        private readonly NotificationService $notifications
    ) {}

    public function placeOrder(array $data, ?User $actor = null): Order
    {
        $chargeMethod = $data['charge_method'] ?? 'room_folio';
        if (! in_array($chargeMethod, Order::ALLOWED_CHARGE_METHODS, true)) {
            throw ValidationException::withMessages([
                'charge_method' => ['Cash orders are not accepted. Use room_folio, card_pos, card_online, or bank_transfer.'],
            ]);
        }

        return DB::transaction(function () use ($data, $actor, $chargeMethod) {
            $outlet = Outlet::findOrFail($data['outlet_id']);
            $booking = ! empty($data['booking_id']) ? Booking::with(['primaryFolio', 'bookingRooms.room', 'guest'])->findOrFail($data['booking_id']) : null;

            $subtotal = 0.0;
            $linePayloads = [];

            foreach ($data['items'] as $entry) {
                $menuItem = MenuItem::where('outlet_id', $outlet->id)->findOrFail($entry['menu_item_id']);
                $qty = max(1, (int) $entry['quantity']);
                $lineTotal = round((float) $menuItem->price * $qty, 2);
                $subtotal += $lineTotal;
                $linePayloads[] = [
                    'menu_item' => $menuItem,
                    'quantity' => $qty,
                    'unit_price' => (float) $menuItem->price,
                    'total_price' => $lineTotal,
                    'special_instructions' => $entry['special_instructions'] ?? null,
                ];
            }

            $tax = round($subtotal * (float) config('hotel.tax_rate', 0.075), 2);
            $service = round($subtotal * (float) config('hotel.service_charge_rate', 0.10), 2);
            $total = round($subtotal + $tax + $service, 2);

            $order = Order::create([
                'order_number' => 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
                'outlet_id' => $outlet->id,
                'booking_id' => $booking?->id,
                'folio_id' => $booking?->primaryFolio?->id,
                'room_id' => $data['room_id'] ?? $booking?->bookingRooms->first()?->room_id,
                'guest_id' => $booking?->guest_id ?? $data['guest_id'] ?? null,
                'table_number' => $data['table_number'] ?? null,
                'order_type' => $data['order_type'] ?? ($outlet->type === 'room_service' ? 'room_service' : 'dine_in'),
                'status' => 'pending',
                'charge_method' => $chargeMethod,
                'subtotal' => $subtotal,
                'tax_amount' => $tax,
                'service_charge_amount' => $service,
                'total_amount' => $total,
                'notes' => $data['notes'] ?? null,
                'placed_by_user_id' => $actor?->id,
            ]);

            foreach ($linePayloads as $line) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'menu_item_id' => $line['menu_item']->id,
                    'name' => $line['menu_item']->name,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'total_price' => $line['total_price'],
                    'special_instructions' => $line['special_instructions'],
                ]);
            }

            // Automatically post to guest folio when charged to room
            if ($chargeMethod === 'room_folio' && $booking?->primaryFolio) {
                $sourceType = match ($outlet->type) {
                    'bar' => 'bar',
                    'room_service' => 'room_service',
                    default => 'restaurant',
                };
                $this->folioService->addCharge(
                    $booking->primaryFolio,
                    $sourceType,
                    "{$outlet->name} Order {$order->order_number}",
                    1,
                    $subtotal,
                    $actor,
                    $order->id
                );
            }

            event(new ServiceQueueUpdated('restaurant', $order->uuid, $order->status, $order->booking_id));
            $this->notifications->notifyRole(
                'restaurant',
                'dining_order',
                "New Order {$order->order_number}",
                "{$outlet->name} — {$order->order_type} ({$order->items()->count()} items)",
                '/staff/restaurant'
            );

            $this->auditService->record('create', $order, null, ['order_number' => $order->order_number, 'total_amount' => $total], 'Dining order placed', $actor?->id);

            return $order->load(['items', 'outlet', 'room']);
        });
    }

    public function updateStatus(Order $order, string $status, User $actor): Order
    {
        $before = ['status' => $order->status];
        $updates = ['status' => $status, 'handled_by_user_id' => $actor->id];

        if ($status === 'preparing' && ! $order->kitchen_started_at) {
            $updates['kitchen_started_at'] = now();
        } elseif ($status === 'ready' && ! $order->ready_at) {
            $updates['ready_at'] = now();
        } elseif ($status === 'delivered' && ! $order->delivered_at) {
            $updates['delivered_at'] = now();
        }

        $order->update($updates);
        event(new ServiceQueueUpdated('restaurant', $order->uuid, $order->status, $order->booking_id));

        if ($order->booking?->guest?->user) {
            $this->notifications->send(
                $order->booking->guest->user,
                'dining',
                "Order {$order->order_number} is {$status}",
                "Your {$order->outlet->name} order status updated to {$status}.",
                "/guest/stays/{$order->booking->uuid}"
            );
        }

        $this->auditService->record('update', $order, $before, ['status' => $status], 'Kitchen order status updated', $actor->id);

        return $order->fresh(['items', 'outlet', 'room']);
    }
}
