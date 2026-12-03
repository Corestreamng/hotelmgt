<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Billing\Services\FolioService;
use App\Domain\Dining\Models\Order;
use App\Domain\Dining\Models\Outlet;
use App\Domain\Dining\Models\ServicesBooking;
use App\Domain\Dining\Services\DiningOrderService;
use App\Domain\Dining\Services\SpaEventsService;
use App\Domain\Housekeeping\Models\EnergyReading;
use App\Domain\Housekeeping\Models\EngineeringAsset;
use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Housekeeping\Models\InventoryItem;
use App\Domain\Housekeeping\Models\LostAndFoundItem;
use App\Domain\Housekeeping\Models\MaintenanceTicket;
use App\Domain\Housekeeping\Models\PurchaseOrder;
use App\Domain\Housekeeping\Models\Supplier;
use App\Domain\Housekeeping\Services\HousekeepingService;
use App\Domain\Housekeeping\Services\InventoryService;
use App\Domain\Housekeeping\Services\MaintenanceService;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\ConciergeService;
use App\Domain\Reservations\Models\Room;
use App\Domain\Shared\Http\ApiResponse;
use App\Domain\Staff\Models\Notification;
use App\Domain\Staff\Models\StaffShift;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class OperationsController extends Controller
{
    public function __construct(
        private readonly HousekeepingService $housekeepingService,
        private readonly MaintenanceService $maintenanceService,
        private readonly DiningOrderService $diningService,
        private readonly SpaEventsService $spaService,
        private readonly InventoryService $inventoryService,
        private readonly FolioService $folioService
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
        $lostAndFound = LostAndFoundItem::with(['room:id,number', 'guest:id,first_name,last_name', 'foundBy:id,name'])
            ->orderByDesc('found_at')
            ->limit(30)
            ->get();

        $inHouseStays = Booking::with(['guest:id,first_name,last_name', 'bookingRooms.room:id,number', 'primaryFolio:id,uuid,folio_number'])
            ->where('status', 'checked_in')
            ->get()
            ->map(fn ($b) => [
                'booking_id' => $b->id,
                'reference' => $b->reference,
                'guest_name' => $b->guest?->full_name,
                'room_id' => $b->bookingRooms->first()?->room_id,
                'room_number' => $b->bookingRooms->first()?->room?->number,
                'folio_uuid' => $b->primaryFolio?->uuid,
            ]);

        return ApiResponse::success([
            'tasks' => $tasks,
            'rooms' => $rooms,
            'lost_and_found' => $lostAndFound,
            'in_house_stays' => $inHouseStays,
        ]);
    }

    public function generateDailyHousekeepingTasks(Request $request): JsonResponse
    {
        Gate::authorize('create', HousekeepingTask::class);

        $inHouseBookings = Booking::with('bookingRooms.room')->where('status', 'checked_in')->get();
        $createdCount = 0;

        foreach ($inHouseBookings as $booking) {
            foreach ($booking->bookingRooms as $br) {
                if (! $br->room) {
                    continue;
                }
                $alreadyToday = HousekeepingTask::where('room_id', $br->room->id)
                    ->whereDate('created_at', today())
                    ->whereIn('status', ['pending', 'in_progress'])
                    ->exists();
                if (! $alreadyToday) {
                    $this->housekeepingService->createTask([
                        'room_id' => $br->room->id,
                        'booking_id' => $booking->id,
                        'task_type' => $request->input('task_type', 'stayover_turn'),
                        'priority' => $booking->guest?->is_vip ? 'high' : 'normal',
                        'linen_notes' => 'Scheduled daily 5-star stayover refresh & amenity replenishment.',
                    ], $request->user());
                    $createdCount++;
                }
            }
        }

        return ApiResponse::success(['created_count' => $createdCount], "{$createdCount} daily suite turn task(s) dispatched.", 201);
    }

    public function postMinibarCharge(Request $request): JsonResponse
    {
        if (! $request->user()->can('housekeeping.update') && ! $request->user()->can('folios.charge')) {
            abort(403);
        }

        $validated = $request->validate([
            'booking_id' => ['required', 'integer', 'exists:bookings,id'],
            'description' => ['required', 'string', 'max:200'],
            'amount' => ['required', 'numeric', 'min:500'],
            'source_type' => ['nullable', 'in:minibar,laundry'],
        ]);

        $booking = Booking::with('primaryFolio')->findOrFail($validated['booking_id']);
        if (! $booking->primaryFolio) {
            return ApiResponse::error('No open folio found for this stay.', 422);
        }

        $item = $this->folioService->addCharge(
            $booking->primaryFolio,
            $validated['source_type'] ?? 'minibar',
            $validated['description'],
            1,
            (float) $validated['amount'],
            $request->user(),
            $booking->id
        );

        return ApiResponse::success($item, 'Itemized minibar/valet charge posted to guest folio.', 201);
    }

    public function createLostAndFound(Request $request): JsonResponse
    {
        if (! $request->user()->can('housekeeping.view') && ! $request->user()->can('bookings.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'description' => ['required', 'string', 'max:200'],
            'location_found' => ['required', 'string', 'max:140'],
            'storage_location' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $item = LostAndFoundItem::create([
            ...$validated,
            'item_code' => 'LNF-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
            'found_by_user_id' => $request->user()->id,
            'found_at' => now(),
            'storage_location' => $validated['storage_location'] ?? 'Executive Housekeeping Vault B2',
            'status' => 'logged',
        ]);

        return ApiResponse::success($item->load(['room:id,number', 'foundBy:id,name']), 'Lost & found item logged into vault.', 201);
    }

    public function updateLostAndFound(string $uuid, Request $request): JsonResponse
    {
        if (! $request->user()->can('housekeeping.update') && ! $request->user()->can('bookings.manage')) {
            abort(403);
        }

        $item = LostAndFoundItem::where('uuid', $uuid)->firstOrFail();
        $validated = $request->validate([
            'status' => ['required', 'in:logged,claimed,dispatched,disposed'],
            'claimed_by_name' => ['nullable', 'string', 'max:140'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $item->update([
            ...$validated,
            'claimed_at' => in_array($validated['status'], ['claimed', 'dispatched'], true) ? now() : $item->claimed_at,
        ]);

        return ApiResponse::success($item->fresh(['room:id,number', 'foundBy:id,name']), 'Lost & found item updated.');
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

        $inHouseStays = Booking::with(['guest:id,first_name,last_name,preferences,allergies', 'bookingRooms.room:id,number'])
            ->where('status', 'checked_in')
            ->get()
            ->map(fn ($b) => [
                'booking_id' => $b->id,
                'reference' => $b->reference,
                'guest_name' => $b->guest?->full_name,
                'allergies' => $b->guest?->allergies ?? [],
                'dietary' => $b->guest?->preferences['dietary'] ?? null,
                'room_id' => $b->bookingRooms->first()?->room_id,
                'room_number' => $b->bookingRooms->first()?->room?->number,
            ]);

        return ApiResponse::success([
            'orders' => $orders,
            'outlets' => $outlets,
            'tables' => $tables,
            'in_house_stays' => $inHouseStays,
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
            ->orderBy('scheduled_date')
            ->orderBy('start_time')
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
            'participants' => ['nullable', 'integer', 'min:1', 'max:250'],
            'setup_style' => ['nullable', 'string', 'max:80'],
            'av_requirements' => ['nullable', 'string', 'max:200'],
            'catering_menu' => ['nullable', 'string', 'max:200'],
            'price' => ['required', 'numeric', 'min:0'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'charge_method' => ['required', 'in:room_folio,card_online,bank_transfer'],
            'notes' => ['nullable', 'string', 'max:500'],
            'beo_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        return ApiResponse::success($this->spaService->bookService($validated, $request->user()), 'Service / BEO scheduled.', 201);
    }

    public function updateServiceBooking(string $uuid, Request $request): JsonResponse
    {
        if (! $request->user()->can('spa_events.manage') && ! $request->user()->can('spa_events.book')) {
            abort(403);
        }

        $srv = ServicesBooking::where('uuid', $uuid)->firstOrFail();
        $validated = $request->validate([
            'status' => ['sometimes', 'in:pending,confirmed,in_progress,completed,cancelled'],
            'therapist_or_resource' => ['sometimes', 'string', 'max:120'],
            'setup_style' => ['sometimes', 'nullable', 'string', 'max:80'],
            'av_requirements' => ['sometimes', 'nullable', 'string', 'max:200'],
            'catering_menu' => ['sometimes', 'nullable', 'string', 'max:200'],
            'beo_notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);

        $srv->update($validated);

        return ApiResponse::success($srv->fresh(['guest:id,first_name,last_name', 'booking:id,reference', 'outlet:id,name']), 'Service / BEO updated.');
    }

    public function assetsIndex(Request $request): JsonResponse
    {
        if (! $request->user()->can('maintenance.view')) {
            abort(403);
        }

        return ApiResponse::success(EngineeringAsset::orderBy('category')->orderBy('asset_code')->get());
    }

    public function createAsset(Request $request): JsonResponse
    {
        if (! $request->user()->can('maintenance.create') && ! $request->user()->can('maintenance.resolve')) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'category' => ['required', 'in:hvac,elevator,power_gen,water_plant,pool_spa,life_safety,kitchen_equipment,it_network'],
            'location' => ['required', 'string', 'max:140'],
            'manufacturer' => ['nullable', 'string', 'max:120'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'reading_metric' => ['nullable', 'string', 'max:140'],
            'next_service_due_at' => ['nullable', 'date'],
        ]);

        $asset = EngineeringAsset::create([
            ...$validated,
            'asset_code' => 'AST-'.strtoupper(Str::random(5)),
            'status' => 'operational',
            'last_serviced_at' => today(),
        ]);

        return ApiResponse::success($asset, 'Engineering plant asset registered.', 201);
    }

    public function updateAsset(string $uuid, Request $request): JsonResponse
    {
        if (! $request->user()->can('maintenance.resolve')) {
            abort(403);
        }

        $asset = EngineeringAsset::where('uuid', $uuid)->firstOrFail();
        $validated = $request->validate([
            'status' => ['sometimes', 'in:operational,attention_required,under_maintenance,offline'],
            'reading_metric' => ['sometimes', 'nullable', 'string', 'max:140'],
            'last_serviced_at' => ['sometimes', 'nullable', 'date'],
            'next_service_due_at' => ['sometimes', 'nullable', 'date'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);

        $asset->update($validated);

        return ApiResponse::success($asset->fresh(), 'Preventive maintenance telemetry logged.');
    }

    public function conciergeLogisticsIndex(Request $request): JsonResponse
    {
        if (! $request->user()->can('bookings.view_any') && ! $request->user()->can('staff.view')) {
            abort(403);
        }

        return ApiResponse::success(
            ConciergeService::with(['guest:id,first_name,last_name', 'booking:id,reference', 'assignedUser:id,name'])
                ->orderByDesc('created_at')
                ->limit(50)
                ->get()
        );
    }

    public function createConciergeService(Request $request): JsonResponse
    {
        if (! $request->user()->can('bookings.manage') && ! $request->user()->can('bookings.view_own')) {
            abort(403);
        }

        $validated = $request->validate([
            'booking_id' => ['nullable', 'integer', 'exists:bookings,id'],
            'guest_id' => ['nullable', 'integer', 'exists:guests,id'],
            'service_type' => ['required', 'in:airport_transfer,chauffeur_charter,luggage_storage,valet_parking,butler_request,external_reservation'],
            'flight_number' => ['nullable', 'string', 'max:30'],
            'vehicle_assigned' => ['nullable', 'string', 'max:100'],
            'driver_name' => ['nullable', 'string', 'max:100'],
            'luggage_count' => ['nullable', 'integer', 'min:0', 'max:30'],
            'tag_numbers' => ['nullable', 'string', 'max:120'],
            'scheduled_at' => ['nullable', 'date'],
            'pickup_location' => ['nullable', 'string', 'max:160'],
            'dropoff_location' => ['nullable', 'string', 'max:160'],
            'fee_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $booking = ! empty($validated['booking_id']) ? Booking::with('primaryFolio')->find($validated['booking_id']) : null;
        $srv = ConciergeService::create([
            ...$validated,
            'ticket_number' => 'CON-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
            'guest_id' => $validated['guest_id'] ?? $booking?->guest_id ?? $request->user()->guestProfile?->id,
            'luggage_count' => $validated['luggage_count'] ?? 0,
            'status' => 'scheduled',
        ]);

        if ($booking?->primaryFolio && (float) ($validated['fee_amount'] ?? 0) > 0) {
            $this->folioService->addCharge(
                $booking->primaryFolio,
                'airport_pickup',
                ucwords(str_replace('_', ' ', $srv->service_type))." ({$srv->ticket_number})",
                1,
                (float) $validated['fee_amount'],
                $request->user(),
                $srv->id
            );
        }

        return ApiResponse::success($srv->load(['guest:id,first_name,last_name', 'booking:id,reference']), 'Bell desk / chauffeur dispatch logged.', 201);
    }

    public function updateConciergeService(string $uuid, Request $request): JsonResponse
    {
        if (! $request->user()->can('bookings.manage')) {
            abort(403);
        }

        $srv = ConciergeService::where('uuid', $uuid)->firstOrFail();
        $validated = $request->validate([
            'status' => ['sometimes', 'in:scheduled,dispatched,in_progress,stored,completed,cancelled'],
            'vehicle_assigned' => ['sometimes', 'nullable', 'string', 'max:100'],
            'driver_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'tag_numbers' => ['sometimes', 'nullable', 'string', 'max:120'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);

        $srv->update($validated);

        return ApiResponse::success($srv->fresh(['guest:id,first_name,last_name', 'booking:id,reference']), 'Concierge dispatch updated.');
    }

    public function inventoryIndex(Request $request): JsonResponse
    {
        if (! $request->user()->can('inventory.view')) {
            abort(403);
        }

        $items = InventoryItem::orderBy('category')->orderBy('name')->get();

        return ApiResponse::success([
            'items' => $items,
            'reorder_alerts_count' => $items->filter(fn ($i) => (float) $i->current_stock <= (float) $i->reorder_level)->count(),
            'purchase_orders' => PurchaseOrder::with('requestedBy:id,name')->orderByDesc('created_at')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
        ]);
    }

    public function createSupplier(Request $request): JsonResponse
    {
        if (! $request->user()->can('inventory.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'category' => ['required', 'in:housekeeping,f_and_b,spa,maintenance,linen,general'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'payment_terms' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        return ApiResponse::success(Supplier::create($validated), 'Supplier record added.', 201);
    }

    public function updateSupplier(string $uuid, Request $request): JsonResponse
    {
        if (! $request->user()->can('inventory.manage')) {
            abort(403);
        }
        $supplier = Supplier::where('uuid', $uuid)->firstOrFail();
        $validated = $request->validate([
            'contact_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'email' => ['sometimes', 'nullable', 'email'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'payment_terms' => ['sometimes', 'string', 'max:80'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);
        $supplier->update($validated);

        return ApiResponse::success($supplier->fresh(), 'Supplier updated.');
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

        $shifts = StaffShift::with('user:id,name,department,email')
            ->orderByDesc('shift_date')
            ->orderBy('start_time')
            ->get();

        $staffList = User::whereHas('roles', fn ($q) => $q->where('name', '!=', 'guest'))
            ->orderBy('name')
            ->get(['id', 'name', 'department', 'email']);

        return ApiResponse::success([
            'shifts' => $shifts,
            'staff' => $staffList,
        ]);
    }

    public function createShift(Request $request): JsonResponse
    {
        if (! $request->user()->can('staff.manage_shifts')) {
            abort(403);
        }

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'department' => ['required', 'string', 'max:60'],
            'shift_date' => ['required', 'date'],
            'start_time' => ['required', 'string', 'max:10'],
            'end_time' => ['required', 'string', 'max:10'],
            'handover_notes' => ['nullable', 'string', 'max:1000'],
            'target_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $shift = StaffShift::create([
            ...$validated,
            'status' => 'scheduled',
            'performance_score' => 95,
        ]);

        return ApiResponse::success($shift->load('user:id,name,department,email'), 'Shift scheduled.', 201);
    }

    public function updateShift(string $uuid, Request $request): JsonResponse
    {
        $shift = StaffShift::where('uuid', $uuid)->firstOrFail();
        $user = $request->user();
        if (! $user->can('staff.manage_shifts') && $shift->user_id !== $user->id) {
            abort(403);
        }

        $validated = $request->validate([
            'action' => ['nullable', 'in:clock_in,clock_out,absent'],
            'handover_notes' => ['nullable', 'string', 'max:1000'],
            'target_notes' => ['nullable', 'string', 'max:255'],
            'performance_score' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $updates = [];
        if (($validated['action'] ?? null) === 'clock_in') {
            $updates['status'] = 'checked_in';
            $updates['attendance_in_at'] = now();
        } elseif (($validated['action'] ?? null) === 'clock_out') {
            $updates['status'] = 'completed';
            $updates['attendance_out_at'] = now();
        } elseif (($validated['action'] ?? null) === 'absent' && $user->can('staff.manage_shifts')) {
            $updates['status'] = 'absent';
        }

        if (array_key_exists('handover_notes', $validated)) {
            $updates['handover_notes'] = $validated['handover_notes'];
        }
        if (array_key_exists('target_notes', $validated) && $user->can('staff.manage_shifts')) {
            $updates['target_notes'] = $validated['target_notes'];
        }
        if (array_key_exists('performance_score', $validated) && $user->can('staff.manage_shifts')) {
            $updates['performance_score'] = $validated['performance_score'];
        }

        $shift->update($updates);

        return ApiResponse::success($shift->fresh('user:id,name,department,email'), 'Shift & attendance updated.');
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

    public function sustainabilityIndex(Request $request): JsonResponse
    {
        if (! $request->user()->can('maintenance.view') && ! $request->user()->can('reports.view')) {
            abort(403);
        }

        return ApiResponse::success(EnergyReading::orderByDesc('reading_date')->limit(14)->get());
    }

    public function logSustainability(Request $request): JsonResponse
    {
        if (! $request->user()->can('maintenance.create') && ! $request->user()->can('maintenance.resolve')) {
            abort(403);
        }

        $validated = $request->validate([
            'reading_date' => ['required', 'date'],
            'solar_kwh' => ['required', 'numeric', 'min:0'],
            'grid_kwh' => ['required', 'numeric', 'min:0'],
            'water_liters' => ['required', 'integer', 'min:0'],
            'recycled_water_liters' => ['required', 'integer', 'min:0'],
            'eco_suites_count' => ['required', 'integer', 'min:0', 'max:500'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $reading = EnergyReading::create([
            ...$validated,
            'carbon_offset_kg' => round((float) $validated['solar_kwh'] * 0.42, 2),
        ]);

        return ApiResponse::success($reading, 'Sustainability & BMS telemetry logged.', 201);
    }
}
