<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Billing\Models\Receipt;
use App\Domain\Billing\Services\PaymentService;
use App\Domain\Billing\Services\ReceiptService;
use App\Domain\Dining\Models\Outlet;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\RatePlan;
use App\Domain\Reservations\Models\Review;
use App\Domain\Reservations\Models\RoomType;
use App\Domain\Reservations\Services\AvailabilityService;
use App\Domain\Reservations\Services\BookingService;
use App\Domain\Reservations\Services\CalendarIcsService;
use App\Domain\Shared\Http\ApiResponse;
use App\Domain\Staff\Models\Setting;
use App\Http\Controllers\Controller;
use App\Http\Requests\BookingStoreRequest;
use App\Http\Requests\PaymentInitiateRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PublicHotelController extends Controller
{
    public function __construct(
        private readonly AvailabilityService $availabilityService,
        private readonly BookingService $bookingService,
        private readonly PaymentService $paymentService,
        private readonly CalendarIcsService $calendarIcs,
        private readonly ReceiptService $receiptService
    ) {}

    public function overview(): JsonResponse
    {
        $settings = Setting::where('is_public', true)->get()->pluck('value', 'key');
        $roomTypes = RoomType::orderBy('sort_order')->get();
        $outlets = Outlet::with(['menuItems' => fn ($q) => $q->where('is_available', true)->orderBy('sort_order')])
            ->where('is_active', true)
            ->get();
        $reviews = Review::with('guest:id,first_name,last_name,vip_tier')
            ->where('is_published', true)
            ->latest()
            ->limit(6)
            ->get();
        $ratePlans = RatePlan::where('is_active', true)->get(['id', 'code', 'name', 'description', 'type', 'discount_percent', 'min_nights', 'promo_code']);

        return ApiResponse::success([
            'settings' => $settings,
            'room_types' => $roomTypes,
            'outlets' => $outlets,
            'reviews' => $reviews,
            'rate_plans' => $ratePlans,
            'extras_catalog' => BookingService::EXTRAS_CATALOG,
            'cashless_methods' => ['card_online', 'bank_transfer', 'gateway_link'],
        ]);
    }

    public function roomTypes(): JsonResponse
    {
        return ApiResponse::success(RoomType::orderBy('sort_order')->get());
    }

    public function availability(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'check_in_date' => ['required', 'date', 'after_or_equal:today'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'adults' => ['nullable', 'integer', 'min:1', 'max:8'],
            'children' => ['nullable', 'integer', 'min:0', 'max:6'],
            'promo_code' => ['nullable', 'string', 'max:40'],
            'rate_plan_code' => ['nullable', 'string', 'max:40'],
        ]);

        $results = $this->availabilityService->search(
            $validated['check_in_date'],
            $validated['check_out_date'],
            (int) ($validated['adults'] ?? 2),
            (int) ($validated['children'] ?? 0),
            $validated['promo_code'] ?? null,
            $validated['rate_plan_code'] ?? null
        );

        return ApiResponse::success($results);
    }

    public function createBooking(BookingStoreRequest $request): JsonResponse
    {
        $booking = $this->bookingService->createBooking($request->validated(), $request->user());

        return ApiResponse::success([
            'booking' => $booking,
            'calendar_ics_url' => url("/api/v1/public/bookings/{$booking->uuid}/calendar.ics"),
        ], 'Reservation created. Complete cashless payment to confirm.', 201);
    }

    public function payBooking(string $uuid, PaymentInitiateRequest $request): JsonResponse
    {
        $booking = Booking::with('primaryFolio')->where('uuid', $uuid)->firstOrFail();
        $result = $this->paymentService->initiatePayment(
            $booking->primaryFolio,
            $request->validated(),
            $request->user()
        );

        return ApiResponse::success([
            'booking' => $booking->fresh(['guest', 'bookingRooms.roomType', 'bookingRooms.room', 'primaryFolio.items', 'primaryFolio.receipts']),
            'payment' => $result['payment'],
            'gateway_data' => $result['gateway_data'],
            'idempotent_replay' => $result['idempotent_replay'],
        ], 'Cashless payment processed.');
    }

    public function lookupBooking(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reference' => ['required', 'string'],
            'email' => ['required', 'email'],
        ]);

        $booking = Booking::with(['guest', 'bookingRooms.roomType', 'bookingRooms.room', 'primaryFolio.items', 'primaryFolio.receipts'])
            ->where('reference', strtoupper(trim($validated['reference'])))
            ->whereHas('guest', fn ($q) => $q->where('email', strtolower(trim($validated['email']))))
            ->firstOrFail();

        return ApiResponse::success($booking);
    }

    public function downloadCalendarIcs(string $uuid): Response
    {
        $booking = Booking::with(['guest', 'bookingRooms.roomType'])->where('uuid', $uuid)->firstOrFail();
        $ics = $this->calendarIcs->generateForBooking($booking);

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"maison-aurelia-{$booking->reference}.ics\"",
        ]);
    }

    public function downloadReceiptPdf(string $bookingUuid, string $receiptUuid): Response
    {
        $booking = Booking::where('uuid', $bookingUuid)->firstOrFail();
        $receipt = Receipt::where('uuid', $receiptUuid)
            ->where('booking_id', $booking->id)
            ->firstOrFail();

        $bytes = $this->receiptService->renderPdfBytes($receipt, $receipt->print_count > 1);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$receipt->receipt_number}.pdf\"",
        ]);
    }
}
