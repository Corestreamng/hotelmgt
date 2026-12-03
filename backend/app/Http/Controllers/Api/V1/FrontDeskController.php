<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\ConciergeMessage;
use App\Domain\Reservations\Models\ConciergeService;
use App\Domain\Reservations\Models\GroupBlock;
use App\Domain\Reservations\Models\Guest;
use App\Domain\Reservations\Models\RatePlan;
use App\Domain\Reservations\Models\Room;
use App\Domain\Reservations\Models\RoomType;
use App\Domain\Reservations\Models\WaitlistEntry;
use App\Domain\Reservations\Services\AvailabilityService;
use App\Domain\Reservations\Services\BookingService;
use App\Domain\Reservations\Services\FrontDeskService;
use App\Domain\Shared\Http\ApiResponse;
use App\Domain\Shared\Services\AuditService;
use App\Events\ConciergeMessageSent;
use App\Http\Controllers\Controller;
use App\Http\Requests\BookingStoreRequest;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FrontDeskController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly FrontDeskService $frontDeskService,
        private readonly AvailabilityService $availabilityService,
        private readonly AuditService $auditService
    ) {}

    public function commandSearch(Request $request): JsonResponse
    {
        if (! $request->user()->can('bookings.view_any') && ! $request->user()->can('rooms.view')) {
            abort(403);
        }

        $q = trim($request->string('q')->toString());
        if ($q === '') {
            return ApiResponse::success(['bookings' => [], 'guests' => [], 'rooms' => []]);
        }

        $bookings = Booking::with(['guest:id,first_name,last_name,email', 'bookingRooms.room:id,number'])
            ->where('reference', 'like', "%{$q}%")
            ->orWhereHas('guest', fn ($g) => $g->where('first_name', 'like', "%{$q}%")->orWhere('last_name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))
            ->limit(8)
            ->get();

        $guests = Guest::where('first_name', 'like', "%{$q}%")
            ->orWhere('last_name', 'like', "%{$q}%")
            ->orWhere('email', 'like', "%{$q}%")
            ->orWhere('phone', 'like', "%{$q}%")
            ->limit(8)
            ->get();

        $rooms = Room::with('roomType:id,name')
            ->where('number', 'like', "%{$q}%")
            ->limit(8)
            ->get();

        return ApiResponse::success([
            'bookings' => $bookings,
            'guests' => $guests,
            'rooms' => $rooms,
        ]);
    }

    public function workspace(Request $request): JsonResponse
    {
        if (! $request->user()->can('bookings.view_any')) {
            abort(403);
        }

        $today = now()->toDateString();

        $arrivals = Booking::with(['guest', 'bookingRooms.roomType', 'bookingRooms.room', 'primaryFolio'])
            ->whereIn('status', ['confirmed', 'pending_payment'])
            ->whereDate('check_in_date', '<=', now()->addDays(2)->toDateString())
            ->orderBy('check_in_date')
            ->get();

        $departures = Booking::with(['guest', 'bookingRooms.roomType', 'bookingRooms.room', 'primaryFolio'])
            ->where('status', 'checked_in')
            ->orderBy('check_out_date')
            ->get();

        $inHouse = Booking::with(['guest', 'bookingRooms.roomType', 'bookingRooms.room', 'primaryFolio.items.voidedBy:id,name', 'primaryFolio.payments.refunds', 'primaryFolio.receipts', 'conciergeMessages.sender:id,name'])
            ->where('status', 'checked_in')
            ->orderBy('check_out_date')
            ->get();

        $allBookings = Booking::with(['guest', 'bookingRooms.roomType', 'bookingRooms.room', 'primaryFolio'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByDesc('created_at')
            ->paginate((int) $request->input('per_page', 20));

        $rooms = Room::with(['roomType:id,name,slug,base_rate'])
            ->orderBy('floor')
            ->orderBy('number')
            ->get();

        $tapeWindowStart = now()->subDays(1)->toDateString();
        $tapeWindowEnd = now()->addDays(10)->toDateString();
        $tapeBookings = Booking::with(['guest:id,first_name,last_name', 'bookingRooms.room:id,number', 'bookingRooms.roomType:id,name'])
            ->whereIn('status', ['pending_payment', 'confirmed', 'checked_in'])
            ->where('check_in_date', '<=', $tapeWindowEnd)
            ->where('check_out_date', '>=', $tapeWindowStart)
            ->orderBy('check_in_date')
            ->get();

        $conciergeThreads = Booking::with(['guest:id,first_name,last_name', 'bookingRooms.room:id,number', 'conciergeMessages.sender:id,name'])
            ->whereHas('conciergeMessages')
            ->orderByDesc('updated_at')
            ->limit(25)
            ->get();

        $groupBlocks = GroupBlock::with('roomType:id,name,base_rate')
            ->orderBy('check_in_date')
            ->get();

        $waitlist = WaitlistEntry::with(['roomType:id,name,base_rate', 'createdBy:id,name'])
            ->orderBy('check_in_date')
            ->limit(40)
            ->get();

        $conciergeServices = ConciergeService::with(['guest:id,first_name,last_name', 'booking:id,reference', 'assignedUser:id,name'])
            ->orderByDesc('scheduled_at')
            ->orderByDesc('created_at')
            ->limit(40)
            ->get();

        // 10-day Yield & Inventory availability grid by Room Type
        $yieldDays = collect(CarbonPeriod::create(now()->startOfDay(), now()->addDays(9)->startOfDay()))
            ->map(fn (Carbon $d) => $d->toDateString())
            ->values();
        $barPlan = RatePlan::where('code', 'BAR')->first() ?? RatePlan::first();
        $roomTypesAll = RoomType::orderBy('sort_order')->get();
        $yieldMatrix = $roomTypesAll->map(function (RoomType $rt) use ($yieldDays, $barPlan) {
            $sellable = Room::where('room_type_id', $rt->id)->where('status', '!=', 'out_of_order')->count();

            return [
                'room_type' => $rt,
                'sellable_rooms' => $sellable,
                'days' => $yieldDays->map(function (string $dateStr) use ($rt, $sellable, $barPlan) {
                    $day = Carbon::parse($dateStr);
                    $next = $day->copy()->addDay();
                    $booked = $this->availabilityService->countBookedRoomsForType($rt->id, $day, $next);
                    $pricing = $barPlan ? $this->availabilityService->calculateStayPricing($rt, $day, $next, $barPlan) : ['average_nightly_rate' => $rt->base_rate];

                    return [
                        'date' => $dateStr,
                        'booked' => $booked,
                        'remaining' => max(0, $sellable - $booked),
                        'bar_rate' => $pricing['average_nightly_rate'],
                    ];
                })->values(),
            ];
        })->values();

        return ApiResponse::success([
            'today' => $today,
            'arrivals' => $arrivals,
            'departures' => $departures,
            'in_house' => $inHouse,
            'bookings' => $allBookings,
            'tape_bookings' => $tapeBookings,
            'concierge_threads' => $conciergeThreads,
            'group_blocks' => $groupBlocks,
            'waitlist' => $waitlist,
            'concierge_services' => $conciergeServices,
            'yield_days' => $yieldDays,
            'yield_matrix' => $yieldMatrix,
            'rooms' => $rooms,
            'room_types' => $roomTypesAll,
        ]);
    }

    public function createWalkIn(BookingStoreRequest $request): JsonResponse
    {
        Gate::authorize('create', Booking::class);
        $payload = $request->validated();
        $payload['source'] = $payload['source'] ?? 'front_desk_walkin';
        $payload['confirm_immediately'] = true;

        $booking = $this->bookingService->createBooking($payload, $request->user());

        return ApiResponse::success($booking, 'Desk reservation created.', 201);
    }

    public function checkIn(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::where('uuid', $uuid)->firstOrFail();
        Gate::authorize('checkIn', $booking);

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'early_check_in' => ['nullable', 'boolean'],
        ]);

        $updated = $this->frontDeskService->checkIn(
            $booking,
            $validated['room_id'] ?? null,
            $request->user(),
            (bool) ($validated['early_check_in'] ?? false)
        );

        return ApiResponse::success($updated, 'Guest checked in and digital key issued.');
    }

    public function moveRoom(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::where('uuid', $uuid)->firstOrFail();
        Gate::authorize('update', $booking);

        $validated = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        return ApiResponse::success(
            $this->frontDeskService->moveRoom($booking, (int) $validated['room_id'], $validated['reason'], $request->user()),
            'Room move completed.'
        );
    }

    public function extendStay(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::where('uuid', $uuid)->firstOrFail();
        Gate::authorize('update', $booking);

        $validated = $request->validate([
            'check_out_date' => ['required', 'date', 'after:today'],
        ]);

        return ApiResponse::success(
            $this->frontDeskService->extendStay($booking, $validated['check_out_date'], $request->user()),
            'Stay extended and folio updated.'
        );
    }

    public function checkOut(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::where('uuid', $uuid)->firstOrFail();
        Gate::authorize('checkOut', $booking);

        $validated = $request->validate([
            'override_reason' => ['nullable', 'string', 'max:500'],
            'late_check_out' => ['nullable', 'boolean'],
        ]);

        $updated = $this->frontDeskService->checkOut(
            $booking,
            $request->user(),
            $validated['override_reason'] ?? null,
            (bool) ($validated['late_check_out'] ?? false)
        );

        return ApiResponse::success($updated, 'Check-out completed. Cleaning task created.');
    }

    public function cancel(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::where('uuid', $uuid)->firstOrFail();
        Gate::authorize('cancel', $booking);

        $validated = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        return ApiResponse::success(
            $this->bookingService->cancelBooking($booking, $validated['reason'], $request->user()),
            'Reservation cancelled.'
        );
    }

    public function noShow(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::where('uuid', $uuid)->firstOrFail();
        Gate::authorize('update', $booking);

        return ApiResponse::success(
            $this->frontDeskService->markNoShow($booking, $request->user()),
            'Booking marked no-show.'
        );
    }

    public function overrideRate(string $uuid, Request $request): JsonResponse
    {
        if (! $request->user()->can('admin.rates') && ! $request->user()->can('folios.discount')) {
            abort(403, 'Manager approval required for rate overrides.');
        }

        $booking = Booking::where('uuid', $uuid)->firstOrFail();
        $validated = $request->validate([
            'nightly_rate' => ['required', 'numeric', 'min:1000'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        return ApiResponse::success(
            $this->frontDeskService->overrideBookingRate($booking, (float) $validated['nightly_rate'], $validated['reason'], $request->user()),
            'Booking rate overridden and audited.'
        );
    }

    public function guests(Request $request): JsonResponse
    {
        if (! $request->user()->can('bookings.view_any')) {
            abort(403);
        }
        $q = trim($request->string('q')->toString());

        $guests = Guest::with('loyaltyAccount')
            ->withCount('bookings')
            ->when($q !== '', fn ($query) => $query->where('first_name', 'like', "%{$q}%")
                ->orWhere('last_name', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%"))
            ->orderByDesc('is_vip')
            ->orderBy('last_name')
            ->paginate((int) $request->input('per_page', 20));

        return ApiResponse::success($guests);
    }

    public function updateGuest(string $uuid, Request $request): JsonResponse
    {
        if (! $request->user()->can('bookings.manage')) {
            abort(403);
        }
        $guest = Guest::where('uuid', $uuid)->firstOrFail();

        $validated = $request->validate([
            'is_vip' => ['sometimes', 'boolean'],
            'vip_tier' => ['sometimes', 'in:standard,silver,gold,platinum'],
            'preferences' => ['sometimes', 'array'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'corporate_account_name' => ['sometimes', 'nullable', 'string', 'max:160'],
        ]);

        $guest->update($validated);

        return ApiResponse::success($guest->fresh('loyaltyAccount'), 'Guest profile updated.');
    }

    public function replyConcierge(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::where('uuid', $uuid)->firstOrFail();
        Gate::authorize('update', $booking);

        $validated = $request->validate(['body' => ['required', 'string', 'max:1500']]);
        $msg = ConciergeMessage::create([
            'booking_id' => $booking->id,
            'sender_user_id' => $request->user()->id,
            'sender_role' => 'staff',
            'body' => $validated['body'],
        ]);

        event(new ConciergeMessageSent($msg, $booking->uuid));

        return ApiResponse::success($msg->load('sender:id,name'), 'Reply sent to guest.', 201);
    }

    public function markConciergeRead(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::where('uuid', $uuid)->firstOrFail();
        Gate::authorize('update', $booking);

        ConciergeMessage::where('booking_id', $booking->id)
            ->where('sender_role', 'guest')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return ApiResponse::success(['marked' => true]);
    }

    public function downloadGuestIdDocument(string $uuid, Request $request): StreamedResponse|JsonResponse
    {
        if (! $request->user()->can('bookings.view_any')) {
            abort(403);
        }

        $guest = Guest::where('uuid', $uuid)->firstOrFail();
        if (! $guest->id_document_path || ! Storage::disk('local')->exists($guest->id_document_path)) {
            return ApiResponse::error('No uploaded ID document on file for this guest.', 404);
        }

        $this->auditService->record(
            'view_id_document',
            $guest,
            null,
            ['guest_uuid' => $guest->uuid, 'id_type' => $guest->id_type],
            'Front desk accessed verified guest ID scan',
            $request->user()->id
        );

        return Storage::disk('local')->download($guest->id_document_path, "id-{$guest->uuid}.".pathinfo($guest->id_document_path, PATHINFO_EXTENSION));
    }

    public function createGroupBlock(Request $request): JsonResponse
    {
        if (! $request->user()->can('bookings.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'block_code' => ['required', 'string', 'max:32', 'unique:group_blocks,block_code'],
            'name' => ['required', 'string', 'max:160'],
            'organization_name' => ['required', 'string', 'max:160'],
            'contact_email' => ['required', 'email'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'rooms_allocated' => ['required', 'integer', 'min:1', 'max:20'],
            'agreed_nightly_rate' => ['required', 'numeric', 'min:10000'],
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'cutoff_date' => ['required', 'date'],
            'billing_instruction' => ['required', 'in:master_all,master_room_only,individual_pay'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $block = GroupBlock::create([
            ...$validated,
            'block_code' => strtoupper(trim($validated['block_code'])),
            'status' => 'definite',
        ]);

        return ApiResponse::success($block->load('roomType'), 'Corporate/Group block created.', 201);
    }

    public function pickupGroupBlock(string $uuid, Request $request): JsonResponse
    {
        if (! $request->user()->can('bookings.create')) {
            abort(403);
        }

        $block = GroupBlock::where('uuid', $uuid)->firstOrFail();
        if ($block->rooms_picked_up >= $block->rooms_allocated) {
            return ApiResponse::error('All allocated rooms in this group block have already been picked up.', 422);
        }

        $validated = $request->validate([
            'guest.first_name' => ['required', 'string', 'max:80'],
            'guest.last_name' => ['required', 'string', 'max:80'],
            'guest.email' => ['required', 'email'],
            'guest.phone' => ['nullable', 'string', 'max:40'],
        ]);

        $booking = $this->bookingService->createBooking([
            'room_type_id' => $block->room_type_id,
            'check_in_date' => $block->check_in_date->toDateString(),
            'check_out_date' => $block->check_out_date->toDateString(),
            'adults' => 1,
            'rooms_count' => 1,
            'source' => 'corporate',
            'confirm_immediately' => true,
            'agreed_nightly_rate' => $block->agreed_nightly_rate,
            'corporate_account' => $block->organization_name,
            'guest' => [
                ...$validated['guest'],
                'corporate_account_name' => $block->organization_name,
            ],
        ], $request->user());

        $booking->update(['group_block_id' => $block->id]);
        $block->increment('rooms_picked_up');

        return ApiResponse::success([
            'booking' => $booking->fresh(['guest', 'bookingRooms.roomType', 'primaryFolio']),
            'group_block' => $block->fresh('roomType'),
        ], "Room picked up from block {$block->block_code}.", 201);
    }

    public function createWaitlist(Request $request): JsonResponse
    {
        if (! $request->user()->can('bookings.create')) {
            abort(403);
        }

        $validated = $request->validate([
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'guest_name' => ['required', 'string', 'max:140'],
            'guest_email' => ['required', 'email'],
            'guest_phone' => ['nullable', 'string', 'max:40'],
            'check_in_date' => ['required', 'date', 'after_or_equal:today'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'adults' => ['nullable', 'integer', 'min:1', 'max:8'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $entry = WaitlistEntry::create([
            ...$validated,
            'adults' => (int) ($validated['adults'] ?? 2),
            'status' => 'waiting',
            'created_by_user_id' => $request->user()->id,
        ]);

        return ApiResponse::success($entry->load('roomType:id,name,base_rate'), 'Guest added to priority waitlist.', 201);
    }

    public function updateWaitlist(string $uuid, Request $request): JsonResponse
    {
        if (! $request->user()->can('bookings.manage')) {
            abort(403);
        }

        $entry = WaitlistEntry::where('uuid', $uuid)->firstOrFail();
        $validated = $request->validate([
            'status' => ['required', 'in:waiting,notified,converted,cancelled'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);
        $entry->update($validated);

        return ApiResponse::success($entry->fresh('roomType:id,name,base_rate'), 'Waitlist status updated.');
    }

    public function issueDigitalKey(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::where('uuid', $uuid)->firstOrFail();
        Gate::authorize('update', $booking);

        $validated = $request->validate([
            'action' => ['required', 'in:issue,rotate,revoke'],
        ]);

        $before = ['digital_key_code' => $booking->digital_key_code];
        $newKey = $validated['action'] === 'revoke'
            ? null
            : 'AUR-'.strtoupper(Str::random(4));

        $booking->update(['digital_key_code' => $newKey]);

        $this->auditService->record(
            'door_key',
            $booking,
            $before,
            ['digital_key_code' => $newKey, 'action' => $validated['action']],
            "Door lock credential {$validated['action']}d via PMS key encoder",
            $request->user()->id
        );

        return ApiResponse::success(
            $booking->fresh(['guest', 'bookingRooms.roomType', 'bookingRooms.room', 'primaryFolio']),
            $newKey ? "Door key encoded: {$newKey}" : 'Door lock credential revoked.'
        );
    }
}
