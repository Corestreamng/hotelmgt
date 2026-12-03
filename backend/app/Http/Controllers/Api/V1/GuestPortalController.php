<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Billing\Services\PaymentService;
use App\Domain\Dining\Models\Outlet;
use App\Domain\Dining\Services\DiningOrderService;
use App\Domain\Dining\Services\SpaEventsService;
use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Housekeeping\Models\MaintenanceTicket;
use App\Domain\Housekeeping\Services\HousekeepingService;
use App\Domain\Housekeeping\Services\MaintenanceService;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\ConciergeMessage;
use App\Domain\Reservations\Models\Review;
use App\Domain\Reservations\Services\BookingService;
use App\Domain\Shared\Http\ApiResponse;
use App\Domain\Shared\Services\NotificationService;
use App\Events\ConciergeMessageSent;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentInitiateRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class GuestPortalController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly PaymentService $paymentService,
        private readonly DiningOrderService $diningService,
        private readonly SpaEventsService $spaService,
        private readonly HousekeepingService $housekeepingService,
        private readonly MaintenanceService $maintenanceService,
        private readonly NotificationService $notifications
    ) {}

    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $guest = $user->guestProfile()->with('loyaltyAccount')->first();

        if (! $guest) {
            return ApiResponse::success([
                'guest' => null,
                'stays' => [],
                'outlets' => Outlet::with(['menuItems' => fn ($q) => $q->where('is_available', true)])->where('is_active', true)->get(),
            ]);
        }

        $stays = Booking::with([
            'bookingRooms.roomType',
            'bookingRooms.room',
            'primaryFolio.items',
            'primaryFolio.payments',
            'primaryFolio.receipts',
            'orders.items',
            'orders.outlet',
            'serviceBookings',
            'conciergeMessages.sender:id,name',
            'conciergeServices',
            'review',
        ])
            ->where('guest_id', $guest->id)
            ->orderByDesc('check_in_date')
            ->get();

        $stayIds = $stays->pluck('id');
        $housekeepingRequests = HousekeepingTask::with('room:id,number')
            ->whereIn('booking_id', $stayIds)
            ->latest()
            ->get();

        $roomIds = $stays->flatMap(fn ($s) => $s->bookingRooms->pluck('room_id'))->filter()->unique();
        $maintenanceReports = MaintenanceTicket::with('room:id,number')
            ->whereIn('room_id', $roomIds)
            ->where('reported_by_user_id', $user->id)
            ->latest()
            ->get();

        return ApiResponse::success([
            'guest' => $guest,
            'stays' => $stays,
            'housekeeping_requests' => $housekeepingRequests,
            'maintenance_reports' => $maintenanceReports,
            'outlets' => Outlet::with(['menuItems' => fn ($q) => $q->where('is_available', true)->orderBy('sort_order')])
                ->where('is_active', true)
                ->get(),
            'rebooking_offer' => [
                'promo_code' => 'AURELIA15',
                'discount_percent' => 15,
                'message' => 'Complimentary 15% Patron privilege for your next direct stay.',
            ],
        ]);
    }

    public function showStay(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::with([
            'guest.loyaltyAccount',
            'bookingRooms.roomType',
            'bookingRooms.room',
            'primaryFolio.items',
            'primaryFolio.payments',
            'primaryFolio.receipts',
            'orders.items',
            'serviceBookings',
            'conciergeMessages.sender:id,name',
            'review',
        ])->where('uuid', $uuid)->firstOrFail();

        Gate::authorize('view', $booking);

        return ApiResponse::success($booking);
    }

    public function digitalCheckIn(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::with('guest')->where('uuid', $uuid)->firstOrFail();
        Gate::authorize('update', $booking);

        $validated = $request->validate([
            'id_type' => ['required', 'in:passport,national_id,drivers_license'],
            'id_number' => ['required', 'string', 'min:4', 'max:60'],
            'nationality' => ['nullable', 'string', 'max:80'],
            'arrival_time' => ['required', 'string', 'max:20'],
            'wakeup_call_at' => ['nullable', 'string', 'max:20'],
            'special_requests' => ['nullable', 'string', 'max:1000'],
            'preferences' => ['nullable'],
            'allergies' => ['nullable'],
            'id_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        if (is_string($validated['preferences'] ?? null)) {
            $decoded = json_decode($validated['preferences'], true);
            $validated['preferences'] = is_array($decoded) ? $decoded : [];
        }
        if (is_string($validated['allergies'] ?? null)) {
            $decodedAllergies = json_decode($validated['allergies'], true);
            $validated['allergies'] = is_array($decodedAllergies)
                ? $decodedAllergies
                : array_values(array_filter(array_map('trim', explode(',', $validated['allergies']))));
        }

        if ($request->hasFile('id_document')) {
            $file = $request->file('id_document');
            $ext = $file->getClientOriginalExtension() ?: 'bin';
            $filename = "guest-ids/{$booking->guest->uuid}-".now()->format('YmdHis').".{$ext}";
            Storage::disk('local')->putFileAs('', $file, $filename);
            $validated['id_document_path'] = $filename;
        }

        return ApiResponse::success(
            $this->bookingService->completeDigitalCheckIn($booking, $validated, $request->user()),
            'Digital check-in completed. Front desk has been notified.'
        );
    }

    public function payFolio(string $uuid, PaymentInitiateRequest $request): JsonResponse
    {
        $booking = Booking::with('primaryFolio')->where('uuid', $uuid)->firstOrFail();
        Gate::authorize('pay', $booking->primaryFolio);

        $result = $this->paymentService->initiatePayment($booking->primaryFolio, $request->validated(), $request->user());

        return ApiResponse::success($result, 'Payment processed.');
    }

    public function placeOrder(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::with('bookingRooms.room')->where('uuid', $uuid)->firstOrFail();
        Gate::authorize('view', $booking);

        $validated = $request->validate([
            'outlet_id' => ['required', 'integer', 'exists:outlets,id'],
            'charge_method' => ['required', 'in:room_folio,card_online,bank_transfer'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer', 'exists:menu_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'items.*.special_instructions' => ['nullable', 'string', 'max:255'],
        ]);

        $order = $this->diningService->placeOrder([
            ...$validated,
            'booking_id' => $booking->id,
            'room_id' => $booking->bookingRooms->first()?->room_id,
            'order_type' => 'room_service',
        ], $request->user());

        return ApiResponse::success($order, 'Order sent to kitchen and posted to your stay.', 201);
    }

    public function bookService(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::with('primaryFolio')->where('uuid', $uuid)->firstOrFail();
        Gate::authorize('view', $booking);

        $validated = $request->validate([
            'category' => ['required', 'in:spa,event,meeting_room,airport_pickup'],
            'service_name' => ['required', 'string', 'max:160'],
            'therapist_or_resource' => ['nullable', 'string', 'max:120'],
            'scheduled_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'string', 'max:10'],
            'end_time' => ['required', 'string', 'max:10'],
            'participants' => ['nullable', 'integer', 'min:1', 'max:120'],
            'price' => ['required', 'numeric', 'min:0'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'charge_method' => ['required', 'in:room_folio,card_online,bank_transfer'],
            'gateway' => ['nullable', 'in:monnify,paystack,flutterwave'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $srv = $this->spaService->bookService([
            ...$validated,
            'booking_id' => $booking->id,
        ], $request->user());

        $paymentResult = null;
        if (in_array($validated['charge_method'], ['card_online', 'bank_transfer'], true) && $booking->primaryFolio) {
            $depositAmount = (float) ($validated['deposit_amount'] ?? $srv->price);
            $paymentResult = $this->paymentService->initiatePayment($booking->primaryFolio, [
                'method' => $validated['charge_method'],
                'gateway' => $validated['gateway'] ?? config('hotel.default_gateway', 'monnify'),
                'amount' => max(100, $depositAmount),
                'complete_immediately' => $validated['charge_method'] === 'card_online',
            ], $request->user());
        }

        return ApiResponse::success([
            'service_booking' => $srv,
            'payment' => $paymentResult['payment'] ?? null,
            'gateway_data' => $paymentResult['gateway_data'] ?? null,
        ], 'Service reserved.', 201);
    }

    public function requestHousekeeping(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::with('bookingRooms')->where('uuid', $uuid)->firstOrFail();
        Gate::authorize('view', $booking);

        $validated = $request->validate([
            'task_type' => ['required', 'in:stayover_turn,turndown,guest_request'],
            'linen_notes' => ['required', 'string', 'max:500'],
            'priority' => ['nullable', 'in:low,normal,high,urgent'],
        ]);

        $roomId = $booking->bookingRooms->first()?->room_id;
        $task = $this->housekeepingService->createTask([
            'room_id' => $roomId,
            'booking_id' => $booking->id,
            'task_type' => $validated['task_type'],
            'priority' => $validated['priority'] ?? 'normal',
            'linen_notes' => $validated['linen_notes'],
        ], $request->user());

        return ApiResponse::success($task, 'Housekeeping request queued.', 201);
    }

    public function reportMaintenance(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::with('bookingRooms')->where('uuid', $uuid)->firstOrFail();
        Gate::authorize('view', $booking);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:1000'],
            'category' => ['required', 'in:plumbing,electrical,hvac,carpentry,it_av,other'],
            'priority' => ['nullable', 'in:low,medium,high,critical'],
        ]);

        $ticket = $this->maintenanceService->createTicket([
            ...$validated,
            'room_id' => $booking->bookingRooms->first()?->room_id,
        ], $request->user());

        return ApiResponse::success($ticket, 'Engineering ticket logged with SLA timer.', 201);
    }

    public function sendConciergeMessage(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::where('uuid', $uuid)->firstOrFail();
        Gate::authorize('view', $booking);

        $validated = $request->validate(['body' => ['required', 'string', 'max:1500']]);
        $msg = ConciergeMessage::create([
            'booking_id' => $booking->id,
            'sender_user_id' => $request->user()->id,
            'sender_role' => 'guest',
            'body' => $validated['body'],
        ]);

        event(new ConciergeMessageSent($msg, $booking->uuid));

        $this->notifications->notifyRole(
            'front_desk',
            'concierge',
            "Concierge Message ({$booking->reference})",
            $validated['body'],
            '/staff/front-desk'
        );

        return ApiResponse::success($msg->load('sender:id,name'), 'Message delivered to concierge.', 201);
    }

    public function markConciergeRead(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::where('uuid', $uuid)->firstOrFail();
        Gate::authorize('view', $booking);

        ConciergeMessage::where('booking_id', $booking->id)
            ->where('sender_role', 'staff')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return ApiResponse::success(['marked' => true]);
    }

    public function submitReview(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::where('uuid', $uuid)->firstOrFail();
        Gate::authorize('view', $booking);

        $validated = $request->validate([
            'overall_rating' => ['required', 'integer', 'min:1', 'max:5'],
            'cleanliness_rating' => ['required', 'integer', 'min:1', 'max:5'],
            'service_rating' => ['required', 'integer', 'min:1', 'max:5'],
            'dining_rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1500'],
        ]);

        $review = Review::updateOrCreate(
            ['booking_id' => $booking->id],
            [
                ...$validated,
                'guest_id' => $booking->guest_id,
                'is_published' => true,
            ]
        );

        return ApiResponse::success($review, 'Thank you for sharing your stay impressions.', 201);
    }
}
