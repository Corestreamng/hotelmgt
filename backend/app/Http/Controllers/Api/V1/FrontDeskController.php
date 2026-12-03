<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\ConciergeMessage;
use App\Domain\Reservations\Models\Guest;
use App\Domain\Reservations\Models\Room;
use App\Domain\Reservations\Models\RoomType;
use App\Domain\Reservations\Services\BookingService;
use App\Domain\Reservations\Services\FrontDeskService;
use App\Domain\Shared\Http\ApiResponse;
use App\Events\ConciergeMessageSent;
use App\Http\Controllers\Controller;
use App\Http\Requests\BookingStoreRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FrontDeskController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly FrontDeskService $frontDeskService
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

        $inHouse = Booking::with(['guest', 'bookingRooms.roomType', 'bookingRooms.room', 'primaryFolio.items', 'primaryFolio.payments', 'primaryFolio.receipts', 'conciergeMessages.sender:id,name'])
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

        return ApiResponse::success([
            'today' => $today,
            'arrivals' => $arrivals,
            'departures' => $departures,
            'in_house' => $inHouse,
            'bookings' => $allBookings,
            'tape_bookings' => $tapeBookings,
            'concierge_threads' => $conciergeThreads,
            'rooms' => $rooms,
            'room_types' => RoomType::orderBy('sort_order')->get(),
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
}
