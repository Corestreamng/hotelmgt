<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Billing\Models\Folio;
use App\Domain\Billing\Models\Receipt;
use App\Domain\Billing\Services\FolioService;
use App\Domain\Billing\Services\PaymentService;
use App\Domain\Billing\Services\ReceiptService;
use App\Domain\Cms\Models\CmsBlock;
use App\Domain\Cms\Models\CmsCollection;
use App\Domain\Cms\Models\CmsMediaAsset;
use App\Domain\Dining\Models\Outlet;
use App\Domain\Dining\Services\SpaEventsService;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\Guest;
use App\Domain\Reservations\Models\RatePlan;
use App\Domain\Reservations\Models\Review;
use App\Domain\Reservations\Models\RoomType;
use App\Domain\Reservations\Services\AvailabilityService;
use App\Domain\Reservations\Services\BookingService;
use App\Domain\Reservations\Services\CalendarIcsService;
use App\Domain\Reservations\Services\FrontDeskService;
use App\Domain\Shared\Http\ApiResponse;
use App\Domain\Staff\Models\Setting;
use App\Http\Controllers\Controller;
use App\Http\Requests\BookingStoreRequest;
use App\Http\Requests\PaymentInitiateRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicHotelController extends Controller
{
    public function __construct(
        private readonly AvailabilityService $availabilityService,
        private readonly BookingService $bookingService,
        private readonly PaymentService $paymentService,
        private readonly CalendarIcsService $calendarIcs,
        private readonly ReceiptService $receiptService,
        private readonly SpaEventsService $spaService,
        private readonly FolioService $folioService,
        private readonly FrontDeskService $frontDeskService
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

        $cmsBlocks = CmsBlock::where('is_published', true)->get()->keyBy('section_key');
        $cmsCollections = CmsCollection::where('is_published', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('collection_type');
        $cmsMedia = CmsMediaAsset::all()->keyBy('asset_key')->map(fn ($m) => [
            'src' => $m->public_url,
            'alt' => $m->alt_text,
            'width' => $m->width,
            'height' => $m->height,
            'category' => $m->category,
        ]);

        return ApiResponse::success([
            'settings' => $settings,
            'room_types' => $roomTypes,
            'outlets' => $outlets,
            'reviews' => $reviews,
            'rate_plans' => $ratePlans,
            'extras_catalog' => BookingService::EXTRAS_CATALOG,
            'cashless_methods' => ['card_online', 'bank_transfer', 'gateway_link'],
            'cms_blocks' => $cmsBlocks,
            'cms_collections' => $cmsCollections,
            'cms_media' => $cmsMedia,
        ]);
    }

    public function streamMedia(string $uuid): StreamedResponse|BinaryFileResponse|JsonResponse
    {
        $asset = CmsMediaAsset::where('uuid', $uuid)->firstOrFail();
        if (! $asset->file_path || ! Storage::disk('public')->exists($asset->file_path)) {
            return ApiResponse::error('Media file not found in public storage.', 404);
        }

        return response()->file(Storage::disk('public')->path($asset->file_path), [
            'Content-Type' => $asset->mime_type ?: 'image/jpeg',
            'Cache-Control' => 'public, max-age=86400',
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

    public function bookPublicService(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'in:spa,event,meeting_room,airport_pickup'],
            'service_name' => ['required', 'string', 'max:160'],
            'therapist_or_resource' => ['nullable', 'string', 'max:120'],
            'scheduled_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'string', 'max:10'],
            'end_time' => ['required', 'string', 'max:10'],
            'participants' => ['nullable', 'integer', 'min:1', 'max:120'],
            'price' => ['required', 'numeric', 'min:1000'],
            'deposit_amount' => ['required', 'numeric', 'min:1000'],
            'charge_method' => ['required', 'in:card_online,bank_transfer'],
            'gateway' => ['nullable', 'in:monnify,paystack,flutterwave'],
            'notes' => ['nullable', 'string', 'max:500'],
            'guest.first_name' => ['required', 'string', 'max:80'],
            'guest.last_name' => ['required', 'string', 'max:80'],
            'guest.email' => ['required', 'email'],
            'guest.phone' => ['nullable', 'string', 'max:40'],
        ]);

        $guest = Guest::firstOrCreate(
            ['email' => strtolower(trim($validated['guest']['email']))],
            [
                'first_name' => $validated['guest']['first_name'],
                'last_name' => $validated['guest']['last_name'],
                'phone' => $validated['guest']['phone'] ?? null,
            ]
        );

        $srv = $this->spaService->bookService([
            ...$validated,
            'guest_id' => $guest->id,
        ], $request->user());

        // Create an open event/spa deposit folio for cashless settlement without room stay
        $booking = Booking::where('guest_id', $guest->id)->latest()->first();
        $paymentResult = null;
        if ($booking && $booking->primaryFolio) {
            $folio = $booking->primaryFolio;
            $this->folioService->addCharge($folio, $validated['category'] === 'spa' ? 'spa' : 'event', $srv->service_name, 1, (float) $srv->price, $request->user(), $srv->id);
            $paymentResult = $this->paymentService->initiatePayment($folio, [
                'method' => $validated['charge_method'],
                'gateway' => $validated['gateway'] ?? config('hotel.default_gateway', 'monnify'),
                'amount' => min((float) $srv->price, (float) $validated['deposit_amount']),
                'complete_immediately' => $validated['charge_method'] === 'card_online',
            ], $request->user());
        } else {
            // Standalone non-stay visitor: return cashless deposit reservation confirmation reference
            $paymentResult = [
                'payment' => [
                    'payment_reference' => 'DEP-'.strtoupper(substr($srv->reference, -6)),
                    'amount' => (float) $validated['deposit_amount'],
                    'status' => $validated['charge_method'] === 'card_online' ? 'paid' : 'awaiting_verification',
                    'method' => $validated['charge_method'],
                ],
                'gateway_data' => [
                    'reference' => $srv->reference,
                    'deposit_amount' => (float) $validated['deposit_amount'],
                ],
            ];
        }

        return ApiResponse::success([
            'service_booking' => $srv,
            'payment' => $paymentResult['payment'] ?? null,
            'gateway_data' => $paymentResult['gateway_data'] ?? null,
        ], 'Spa / Event reservation & cashless deposit processed.', 201);
    }

    public function kioskLookup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reference' => ['required', 'string', 'max:40'],
            'last_name' => ['required', 'string', 'max:80'],
        ]);

        $ref = strtoupper(trim($validated['reference']));
        $last = strtolower(trim($validated['last_name']));

        $booking = Booking::with(['guest', 'bookingRooms.roomType', 'bookingRooms.room', 'primaryFolio.items', 'primaryFolio.receipts'])
            ->where('reference', $ref)
            ->whereHas('guest', fn ($q) => $q->whereRaw('LOWER(last_name) = ?', [$last]))
            ->first();

        if (! $booking) {
            return ApiResponse::error('No reservation found matching that reference and surname.', 404);
        }

        return ApiResponse::success($booking);
    }

    public function kioskCheckIn(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reference' => ['required', 'string', 'max:40'],
            'last_name' => ['required', 'string', 'max:80'],
            'id_type' => ['nullable', 'in:passport,national_id,drivers_license'],
            'id_number' => ['nullable', 'string', 'min:4', 'max:60'],
            'arrival_time' => ['nullable', 'string', 'max:20'],
        ]);

        $booking = Booking::with(['guest', 'bookingRooms.room', 'primaryFolio'])
            ->where('reference', strtoupper(trim($validated['reference'])))
            ->whereHas('guest', fn ($q) => $q->whereRaw('LOWER(last_name) = ?', [strtolower(trim($validated['last_name']))]))
            ->firstOrFail();

        if (! $booking->digital_check_in_completed_at && ! empty($validated['id_number'])) {
            $booking = $this->bookingService->completeDigitalCheckIn($booking, [
                'id_type' => $validated['id_type'] ?? 'passport',
                'id_number' => $validated['id_number'],
                'arrival_time' => $validated['arrival_time'] ?? now()->format('H:i'),
            ]);
        }

        $booking->refresh();
        $balance = (float) ($booking->primaryFolio?->balance ?? 0);
        if ($balance > 0) {
            return ApiResponse::success([
                'checked_in' => false,
                'requires_payment' => true,
                'booking' => $booking->load(['guest', 'bookingRooms.roomType', 'bookingRooms.room', 'primaryFolio.items', 'primaryFolio.receipts']),
            ], 'Clear outstanding cashless folio balance at kiosk to dispense your digital suite key.');
        }

        if ($booking->status === 'confirmed' && $booking->check_in_date->lte(now()->endOfDay())) {
            $booking = $this->frontDeskService->checkIn($booking, $booking->bookingRooms->first()?->room_id);
        }

        return ApiResponse::success([
            'checked_in' => $booking->status === 'checked_in',
            'requires_payment' => false,
            'booking' => $booking->fresh(['guest', 'bookingRooms.roomType', 'bookingRooms.room', 'primaryFolio.items', 'primaryFolio.receipts']),
        ], 'Self-service check-in complete. Your digital key is active.');
    }
}
