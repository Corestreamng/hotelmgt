<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Dining\Models\Order;
use App\Domain\Dining\Models\Outlet;
use App\Domain\Dining\Models\ServicesBooking;
use App\Domain\Dining\Services\DiningOrderService;
use App\Domain\Dining\Services\SpaEventsService;
use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Housekeeping\Models\InventoryItem;
use App\Domain\Housekeeping\Models\MaintenanceTicket;
use App\Domain\Housekeeping\Models\PurchaseOrder;
use App\Domain\Housekeeping\Services\HousekeepingService;
use App\Domain\Housekeeping\Services\InventoryService;
use App\Domain\Housekeeping\Services\MaintenanceService;
use App\Domain\Reservations\Models\Room;
use App\Domain\Shared\Http\ApiResponse;
use App\Domain\Staff\Models\Notification;
use App\Domain\Staff\Models\StaffShift;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OperationsController extends Controller
{
    public function __construct(
        private readonly HousekeepingService $housekeepingService,
        private readonly MaintenanceService $maintenanceService,
        private readonly DiningOrderService $diningService,
        private readonly SpaEventsService $spaService,
        private readonly InventoryService $inventoryService
    ) {}

    public function housekeepingBoard(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', HousekeepingTask::class);

        $tasks = HousekeepingTask::with(['room.roomType', 'assignee:id,name', 'inspector:id,name', 'booking.guest:id,first_name,last_name'])
            ->when($request->filled('floor'), fn ($q) => $q->whereHas('room', fn ($r) => $r->where('floor', $request->integer('floor'))))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'normal' THEN 3 ELSE 4 END")
            ->orderBy('due_at')
            ->get();

        $rooms = Room::with('roomType:id,name')->orderBy('floor')->orderBy('number')->get();

        return ApiResponse::success(['tasks' => $tasks, 'rooms' => $rooms]);
    }

    public function createHousekeepingTask(Request $request): JsonResponse
    {
        Gate::authorize('create', HousekeepingTask::class);

        $validated = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'task_type' => ['required', 'in:checkout_clean,stayover_turn,deep_clean,turndown,inspection,guest_request'],
            'priority' => ['nullable', 'in:low,normal,high,urgent'],
            'linen_notes' => ['nullable', 'string', 'max:500'],
            'assigned_to_user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        return ApiResponse::success(
            $this->housekeepingService->createTask($validated, $request->user()),
            'Housekeeping task created.',
            201
        );
    }

    public function updateHousekeepingTask(string $uuid, Request $request): JsonResponse
    {
        $task = HousekeepingTask::where('uuid', $uuid)->firstOrFail();
        Gate::authorize('update', $task);

        $validated = $request->validate([
            'status' => ['sometimes', 'in:pending,in_progress,completed,inspected'],
            'assigned_to_user_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'checklist' => ['sometimes', 'array'],
            'linen_notes' => ['sometimes', 'nullable', 'string', 'max:500'],
            'lost_and_found_notes' => ['sometimes', 'nullable', 'string', 'max:500'],
            'minibar_restock' => ['sometimes', 'array'],
        ]);

        return ApiResponse::success(
            $this->housekeepingService->updateTask($task, $validated, $request->user()),
            'Housekeeping task updated.'
        );
    }

    public function updateRoomStatus(string $uuid, Request $request): JsonResponse
    {
        if (! $request->user()->can('rooms.update_status')) {
            abort(403);
        }
        $room = Room::where('uuid', $uuid)->firstOrFail();
        $validated = $request->validate([
            'status' => ['required', 'in:clean,dirty,inspected,out_of_order'],
        ]);

        return ApiResponse::success(
            $this->housekeepingService->updateRoomStatus($room, $validated['status'], $request->user()),
            'Room status updated.'
        );
    }

    public function maintenanceTickets(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', MaintenanceTicket::class);

        $tickets = MaintenanceTicket::with(['room', 'reporter:id,name', 'assignee:id,name'])
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->string('priority')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByRaw("CASE priority WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END")
            ->orderBy('sla_due_at')
            ->get();

        return ApiResponse::success($tickets);
    }

    public function createMaintenanceTicket(Request $request): JsonResponse
    {
        Gate::authorize('create', MaintenanceTicket::class);

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'location_label' => ['nullable', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:1000'],
            'category' => ['required', 'in:plumbing,electrical,hvac,carpentry,it_av,other'],
            'priority' => ['required', 'in:low,medium,high,critical'],
            'blocks_room' => ['nullable', 'boolean'],
            'assigned_to_user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        return ApiResponse::success(
            $this->maintenanceService->createTicket($validated, $request->user()),
            'Maintenance ticket logged.',
            201
        );
    }

    public function updateMaintenanceTicket(string $uuid, Request $request): JsonResponse
    {
        $ticket = MaintenanceTicket::where('uuid', $uuid)->firstOrFail();
        Gate::authorize('update', $ticket);

        $validated = $request->validate([
            'status' => ['sometimes', 'in:open,assigned,in_progress,resolved,closed'],
            'priority' => ['sometimes', 'in:low,medium,high,critical'],
            'assigned_to_user_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'blocks_room' => ['sometimes', 'boolean'],
            'resolution_notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);

        return ApiResponse::success(
            $this->maintenanceService->updateTicket($ticket, $validated, $request->user()),
            'Maintenance ticket updated.'
        );
    }

    public function restaurantQueue(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Order::class);

        $orders = Order::with(['items', 'outlet:id,name,type', 'room:id,number', 'guest:id,first_name,last_name'])
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        $outlets = Outlet::with(['menuItems' => fn ($q) => $q->orderBy('sort_order')])->get();
        $tables = collect(range(1, 12))->map(function ($num) use ($orders) {
            $code = 'T-'.str_pad((string) $num, 2, '0', STR_PAD_LEFT);
            $activeOrder = $orders->first(fn ($o) => $o->table_number === $code && ! in_array($o->status, ['delivered', 'cancelled'], true));

            return [
                'table_number' => $code,
                'seats' => $num <= 4 ? 2 : ($num <= 10 ? 4 : 8),
                'status' => $activeOrder ? 'occupied' : 'available',
                'active_order' => $activeOrder,
            ];
        });

        return ApiResponse::success([
            'orders' => $orders,
            'outlets' => $outlets,
            'tables' => $tables,
        ]);
    }

    public function createOrder(Request $request): JsonResponse
    {
        Gate::authorize('create', Order::class);

        $validated = $request->validate([
            'outlet_id' => ['required', 'integer', 'exists:outlets,id'],
            'booking_id' => ['nullable', 'integer', 'exists:bookings,id'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'table_number' => ['nullable', 'string', 'max:20'],
            'order_type' => ['required', 'in:dine_in,room_service,bar_tab'],
            'charge_method' => ['required', 'in:room_folio,card_pos,card_online,bank_transfer'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer', 'exists:menu_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'items.*.special_instructions' => ['nullable', 'string', 'max:255'],
        ]);

        return ApiResponse::success(
            $this->diningService->placeOrder($validated, $request->user()),
            'Order sent to kitchen.',
            201
        );
    }

    public function updateOrderStatus(string $uuid, Request $request): JsonResponse
    {
        $order = Order::where('uuid', $uuid)->firstOrFail();
        Gate::authorize('update', $order);

        $validated = $request->validate(['status' => ['required', 'in:pending,preparing,ready,delivered,cancelled']]);

        return ApiResponse::success(
            $this->diningService->updateStatus($order, $validated['status'], $request->user()),
            'Order status updated.'
        );
    }

    public function serviceBookings(Request $request): JsonResponse
    {
        if (! $request->user()->can('spa_events.view')) {
            abort(403);
        }
        $items = ServicesBooking::with(['guest:id,first_name,last_name', 'booking:id,reference', 'outlet:id,name'])
            ->orderByDesc('scheduled_date')
            ->get();

        return ApiResponse::success($items);
    }

    public function createServiceBooking(Request $request): JsonResponse
    {
        if (! $request->user()->can('spa_events.book')) {
            abort(403);
        }
        $validated = $request->validate([
            'booking_id' => ['nullable', 'integer', 'exists:bookings,id'],
            'guest_id' => ['nullable', 'integer', 'exists:guests,id'],
            'category' => ['required', 'in:spa,event,meeting_room,airport_pickup'],
            'service_name' => ['required', 'string', 'max:160'],
            'therapist_or_resource' => ['nullable', 'string', 'max:120'],
            'scheduled_date' => ['required', 'date'],
            'start_time' => ['required', 'string', 'max:10'],
            'end_time' => ['required', 'string', 'max:10'],
            'participants' => ['nullable', 'integer', 'min:1', 'max:120'],
            'price' => ['required', 'numeric', 'min:0'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'charge_method' => ['required', 'in:room_folio,card_online,bank_transfer'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        return ApiResponse::success($this->spaService->bookService($validated, $request->user()), 'Service scheduled.', 201);
    }

    public function inventoryIndex(Request $request): JsonResponse
    {
        if (! $request->user()->can('inventory.view')) {
            abort(403);
        }

        return ApiResponse::success([
            'items' => InventoryItem::orderBy('category')->orderBy('name')->get(),
            'purchase_orders' => PurchaseOrder::with('requestedBy:id,name')->orderByDesc('created_at')->get(),
        ]);
    }

    public function adjustInventory(string $uuid, Request $request): JsonResponse
    {
        if (! $request->user()->can('inventory.manage')) {
            abort(403);
        }
        $item = InventoryItem::where('uuid', $uuid)->firstOrFail();
        $validated = $request->validate([
            'delta' => ['required', 'numeric'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        return ApiResponse::success(
            $this->inventoryService->adjustStock($item, (float) $validated['delta'], $validated['reason'], $request->user()),
            'Stock adjusted.'
        );
    }

    public function createPurchaseOrder(Request $request): JsonResponse
    {
        if (! $request->user()->can('inventory.manage')) {
            abort(403);
        }
        $validated = $request->validate([
            'supplier_name' => ['required', 'string', 'max:120'],
            'supplier_email' => ['nullable', 'email'],
            'department' => ['required', 'string', 'max:60'],
            'expected_date' => ['nullable', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.inventory_item_id' => ['nullable', 'integer'],
            'items.*.name' => ['required', 'string'],
            'items.*.quantity' => ['required', 'numeric', 'min:1'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        return ApiResponse::success($this->inventoryService->createPurchaseOrder($validated, $request->user()), 'Purchase order created.', 201);
    }

    public function receivePurchaseOrder(string $uuid, Request $request): JsonResponse
    {
        $po = PurchaseOrder::where('uuid', $uuid)->firstOrFail();

        return ApiResponse::success($this->inventoryService->receivePurchaseOrder($po, $request->user()), 'Purchase order received.');
    }

    public function shifts(Request $request): JsonResponse
    {
        if (! $request->user()->can('staff.view')) {
            abort(403);
        }

        return ApiResponse::success(
            StaffShift::with('user:id,name,department,email')->orderByDesc('shift_date')->get()
        );
    }

    public function notifications(Request $request): JsonResponse
    {
        $items = Notification::where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->limit(30)
            ->get();

        return ApiResponse::success($items);
    }

    public function markNotificationRead(string $uuid, Request $request): JsonResponse
    {
        $notification = Notification::where('uuid', $uuid)->where('user_id', $request->user()->id)->firstOrFail();
        $notification->update(['read_at' => now()]);

        return ApiResponse::success($notification);
    }
}
