<?php

namespace App\Domain\Reservations\Services;

use App\Domain\Billing\Models\Folio;
use App\Domain\Billing\Models\FolioItem;
use App\Domain\Billing\Services\FolioService;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\BookingRoom;
use App\Domain\Reservations\Models\Guest;
use App\Domain\Reservations\Models\LoyaltyAccount;
use App\Domain\Reservations\Models\Room;
use App\Domain\Reservations\Models\RoomType;
use App\Domain\Shared\Services\AuditService;
use App\Domain\Shared\Services\NotificationService;
use App\Domain\Shared\Support\HotelConfig;
use App\Events\RoomStatusUpdated;
use App\Jobs\SendGuestCommunicationJob;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public const EXTRAS_CATALOG = [
        'breakfast' => ['label' => 'Artisanal Morning Breakfast (per night)', 'price' => 35000, 'per_night' => true],
        'airport_pickup' => ['label' => 'Chauffeured Airport Transfer (One-Way)', 'price' => 85000, 'per_night' => false],
        'spa_credit' => ['label' => 'Aurelia Hammam & Botanical Ritual Credit', 'price' => 120000, 'per_night' => false],
        'late_checkout_guarantee' => ['label' => 'Guaranteed 16:00 Late Departure', 'price' => 75000, 'per_night' => false],
    ];

    public function __construct(
        private readonly AvailabilityService $availabilityService,
        private readonly FolioService $folioService,
        private readonly AuditService $auditService,
        private readonly NotificationService $notifications
    ) {}

    public function createBooking(array $data, ?User $actor = null): Booking
    {
        return DB::transaction(function () use ($data, $actor) {
            $checkIn = Carbon::parse($data['check_in_date'])->startOfDay();
            $checkOut = Carbon::parse($data['check_out_date'])->startOfDay();

            if ($checkOut->lte($checkIn)) {
                throw ValidationException::withMessages([
                    'check_out_date' => ['Check-out date must be after check-in date.'],
                ]);
            }

            $nights = $checkIn->diffInDays($checkOut);
            // Lock room type row first so concurrent MySQL transactions serialize per category
            $roomType = RoomType::where('id', $data['room_type_id'])->lockForUpdate()->firstOrFail();
            $ratePlan = $this->availabilityService->resolveRatePlan(
                $nights,
                $data['promo_code'] ?? null,
                $data['rate_plan_code'] ?? null
            );

            $restrictionError = $this->availabilityService->validateStayRestrictions($roomType, $ratePlan, $checkIn, $checkOut, $nights);
            if ($restrictionError !== null) {
                throw ValidationException::withMessages([
                    'check_out_date' => [$restrictionError],
                ]);
            }

            // Lock sellable rooms for this type to prevent race-condition double booking
            $sellableCount = Room::query()
                ->where('room_type_id', $roomType->id)
                ->where('status', '!=', 'out_of_order')
                ->lockForUpdate()
                ->count();

            $bookedCount = $this->availabilityService->countBookedRoomsForType($roomType->id, $checkIn, $checkOut, true);
            $requestedRooms = (int) ($data['rooms_count'] ?? 1);

            if (($sellableCount - $bookedCount) < $requestedRooms) {
                throw ValidationException::withMessages([
                    'room_type_id' => ['No rooms of this category remain available for the selected dates.'],
                ]);
            }

            $availablePhysicalRooms = $this->availabilityService->getAvailablePhysicalRooms(
                $roomType->id,
                $checkIn,
                $checkOut,
                true
            );

            if ($availablePhysicalRooms->count() < $requestedRooms) {
                throw ValidationException::withMessages([
                    'room_type_id' => ['Insufficient unallocated inventory for the selected dates.'],
                ]);
            }

            $guest = $this->resolveOrCreateGuest($data['guest'], $actor);
            $pricing = $this->availabilityService->calculateStayPricing($roomType, $checkIn, $checkOut, $ratePlan);
            if (! empty($data['agreed_nightly_rate']) && (float) $data['agreed_nightly_rate'] > 0) {
                $agreed = round((float) $data['agreed_nightly_rate'], 2);
                $pricing['average_nightly_rate'] = $agreed;
                $pricing['room_subtotal'] = round($agreed * $nights, 2);
            }

            $extrasInput = $data['extras'] ?? [];
            $selectedExtras = [];
            $extrasSubtotal = 0.0;

            foreach ($extrasInput as $extraKey) {
                if (isset(self::EXTRAS_CATALOG[$extraKey])) {
                    $meta = self::EXTRAS_CATALOG[$extraKey];
                    $qty = $meta['per_night'] ? $nights * $requestedRooms : $requestedRooms;
                    $lineTotal = $meta['price'] * $qty;
                    $extrasSubtotal += $lineTotal;
                    $selectedExtras[] = [
                        'key' => $extraKey,
                        'label' => $meta['label'],
                        'quantity' => $qty,
                        'unit_price' => $meta['price'],
                        'total' => $lineTotal,
                    ];
                }
            }

            $roomSubtotal = $pricing['room_subtotal'] * $requestedRooms;
            $taxRate = HotelConfig::taxRate();
            $serviceRate = HotelConfig::serviceChargeRate();
            $chargeableSubtotal = $roomSubtotal + $extrasSubtotal;
            $taxAmount = round($chargeableSubtotal * $taxRate, 2);
            $serviceAmount = round($chargeableSubtotal * $serviceRate, 2);
            $grandTotal = round($chargeableSubtotal + $taxAmount + $serviceAmount, 2);

            $booking = Booking::create([
                'reference' => $this->generateBookingReference(),
                'guest_id' => $guest->id,
                'rate_plan_id' => $ratePlan->id,
                'source' => $data['source'] ?? 'direct_web',
                'status' => ($data['confirm_immediately'] ?? false) ? 'confirmed' : 'pending_payment',
                'check_in_date' => $checkIn->toDateString(),
                'check_out_date' => $checkOut->toDateString(),
                'nights' => $nights,
                'adults' => (int) ($data['adults'] ?? 2),
                'children' => (int) ($data['children'] ?? 0),
                'special_requests' => $data['special_requests'] ?? null,
                'extras' => $selectedExtras,
                'promo_code' => $data['promo_code'] ?? null,
                'currency' => $roomType->currency,
                'total_room_amount' => $roomSubtotal,
                'total_extras_amount' => $extrasSubtotal,
                'tax_amount' => $taxAmount,
                'service_charge_amount' => $serviceAmount,
                'total_amount' => $grandTotal,
                'created_by_user_id' => $actor?->id,
            ]);

            $assignedRooms = $availablePhysicalRooms->take($requestedRooms);
            foreach ($assignedRooms as $physicalRoom) {
                BookingRoom::create([
                    'booking_id' => $booking->id,
                    'room_type_id' => $roomType->id,
                    'room_id' => $physicalRoom->id,
                    'nightly_rate' => $pricing['average_nightly_rate'],
                    'guests_count' => (int) ($data['adults'] ?? 2) + (int) ($data['children'] ?? 0),
                    'status' => 'assigned',
                ]);

                if ($checkIn->isToday()) {
                    $physicalRoom->update(['occupancy_status' => 'reserved']);
                    event(new RoomStatusUpdated($physicalRoom));
                }
            }

            $folio = Folio::create([
                'folio_number' => $this->folioService->generateFolioNumber(),
                'booking_id' => $booking->id,
                'guest_id' => $guest->id,
                'folio_type' => ! empty($data['corporate_account']) ? 'corporate_city_ledger' : 'guest',
                'corporate_account' => $data['corporate_account'] ?? $guest->corporate_account_name,
                'status' => 'open',
                'currency' => $booking->currency,
            ]);

            $this->folioService->addCharge(
                folio: $folio,
                sourceType: 'room_charge',
                description: "{$roomType->name} ({$nights} nights @ {$ratePlan->name})",
                quantity: $requestedRooms,
                unitPrice: $pricing['room_subtotal'],
                actor: $actor,
                sourceId: $booking->id
            );

            foreach ($selectedExtras as $extra) {
                $sourceType = match ($extra['key']) {
                    'breakfast' => 'breakfast',
                    'airport_pickup' => 'airport_pickup',
                    'spa_credit' => 'spa',
                    default => 'late_checkout',
                };
                $this->folioService->addCharge(
                    folio: $folio,
                    sourceType: $sourceType,
                    description: $extra['label'],
                    quantity: $extra['quantity'],
                    unitPrice: $extra['unit_price'],
                    actor: $actor,
                    sourceId: $booking->id
                );
            }

            $this->auditService->record(
                'create',
                $booking,
                null,
                ['reference' => $booking->reference, 'total_amount' => $booking->total_amount, 'status' => $booking->status],
                $data['source'] ?? 'direct_web',
                $actor?->id
            );

            if ($guest->user) {
                $this->notifications->send(
                    $guest->user,
                    'booking',
                    "Reservation {$booking->reference} Created",
                    "Your stay from {$booking->check_in_date->format('M j')} to {$booking->check_out_date->format('M j, Y')} has been registered.",
                    "/guest/stays/{$booking->uuid}"
                );
            }

            $this->notifications->notifyRole(
                'front_desk',
                'booking',
                "New Reservation {$booking->reference}",
                "{$guest->full_name} booked {$roomType->name} ({$nights} nights).",
                '/staff/front-desk'
            );

            SendGuestCommunicationJob::dispatch(
                $guest->user_id,
                'booking_confirmation',
                $guest->email,
                $guest->phone,
                "Reservation Confirmed — {$booking->reference}",
                "Dear {$guest->first_name},\n\nYour reservation {$booking->reference} at ".HotelConfig::propertyName()." ({$roomType->name}, {$checkIn->format('M j')} to {$checkOut->format('M j, Y')}) is recorded.\nTotal due: {$booking->currency} ".number_format((float) $booking->total_amount, 2).'.',
                HotelConfig::propertyName().": Booking {$booking->reference} confirmed for {$checkIn->format('d M')}-{$checkOut->format('d M')}.",
                'View Your Stay',
                url("/guest/stays/{$booking->uuid}")
            );

            return $booking->load(['guest', 'ratePlan', 'bookingRooms.roomType', 'bookingRooms.room', 'primaryFolio.items']);
        });
    }

    public function completeDigitalCheckIn(Booking $booking, array $payload, ?User $actor = null): Booking
    {
        return DB::transaction(function () use ($booking, $payload, $actor) {
            $guest = $booking->guest;
            $guestUpdates = [
                'id_type' => $payload['id_type'] ?? $guest->id_type,
                'id_number_encrypted' => $payload['id_number'] ?? $guest->id_number_encrypted,
                'nationality' => $payload['nationality'] ?? $guest->nationality,
                'preferences' => array_merge($guest->preferences ?? [], $payload['preferences'] ?? []),
            ];
            if (array_key_exists('allergies', $payload) && is_array($payload['allergies'])) {
                $guestUpdates['allergies'] = $payload['allergies'];
            }
            if (! empty($payload['id_document_path'])) {
                $guestUpdates['id_document_path'] = $payload['id_document_path'];
                $guestUpdates['id_document_uploaded_at'] = now();
            }
            $guest->update($guestUpdates);

            $booking->update([
                'arrival_time' => $payload['arrival_time'] ?? $booking->arrival_time,
                'wakeup_call_at' => $payload['wakeup_call_at'] ?? $booking->wakeup_call_at,
                'special_requests' => $payload['special_requests'] ?? $booking->special_requests,
                'digital_check_in_completed_at' => now(),
            ]);

            $this->auditService->record(
                'update',
                $booking,
                ['digital_check_in_completed_at' => null],
                ['digital_check_in_completed_at' => $booking->digital_check_in_completed_at?->toIso8601String(), 'id_document_uploaded' => ! empty($guestUpdates['id_document_path'])],
                'Guest completed digital pre-arrival check-in',
                $actor?->id
            );

            $this->notifications->notifyRole(
                'front_desk',
                'pre_arrival',
                "Digital Check-In Ready: {$booking->reference}",
                "{$guest->full_name} completed pre-arrival ID & preferences (ETA: {$booking->arrival_time}).",
                '/staff/front-desk'
            );

            SendGuestCommunicationJob::dispatch(
                $guest->user_id,
                'pre_arrival',
                $guest->email,
                $guest->phone,
                "Pre-Arrival Verified — {$booking->reference}",
                "Dear {$guest->first_name},\n\nYour digital check-in for {$booking->reference} (ETA {$booking->arrival_time}) is verified. Our Bourdillon front desk team awaits your arrival.",
                HotelConfig::propertyName().": Pre-arrival verified for {$booking->reference} (ETA {$booking->arrival_time}).",
                'Open Digital Sanctuary',
                url("/guest/stays/{$booking->uuid}")
            );

            return $booking->fresh(['guest', 'bookingRooms.roomType', 'bookingRooms.room', 'primaryFolio']);
        });
    }

    public function cancelBooking(Booking $booking, string $reason, ?User $actor = null): Booking
    {
        return DB::transaction(function () use ($booking, $reason, $actor) {
            if (in_array($booking->status, ['checked_out', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'status' => ['Booking cannot be cancelled in its current state.'],
                ]);
            }

            $before = ['status' => $booking->status];
            $fee = 0.0;
            $hoursUntilArrival = now()->diffInHours($booking->check_in_date->copy()->setTime(15, 0), false);
            $ratePlan = $booking->ratePlan;

            if ($ratePlan && (! $ratePlan->is_refundable || $hoursUntilArrival < $ratePlan->cancellation_hours)) {
                $fee = round((float) $booking->total_room_amount * ((float) $ratePlan->cancellation_fee_percent / 100), 2);
            }

            $booking->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancellation_fee' => $fee,
                'cancellation_reason' => $reason,
            ]);

            foreach ($booking->bookingRooms as $br) {
                if ($br->room && $br->room->occupancy_status === 'reserved') {
                    $br->room->update(['occupancy_status' => 'vacant']);
                    event(new RoomStatusUpdated($br->room));
                }
            }

            if ($fee > 0 && $booking->primaryFolio) {
                // Void original room charges and post cancellation fee
                FolioItem::where('folio_id', $booking->primaryFolio->id)
                    ->where('source_type', 'room_charge')
                    ->update(['is_voided' => true, 'void_reason' => 'Booking cancelled']);

                $this->folioService->addCharge(
                    $booking->primaryFolio,
                    'cancellation_fee',
                    "Cancellation policy fee ({$reason})",
                    1,
                    $fee,
                    $actor,
                    $booking->id
                );
            }

            $this->auditService->record('update', $booking, $before, ['status' => 'cancelled', 'cancellation_fee' => $fee], $reason, $actor?->id);

            return $booking->fresh(['guest', 'primaryFolio.items', 'bookingRooms.room']);
        });
    }

    private function resolveOrCreateGuest(array $guestData, ?User $actor): Guest
    {
        $email = strtolower(trim($guestData['email']));
        $phone = trim($guestData['phone'] ?? '');
        $duplicateHash = hash('sha256', $email.'|'.preg_replace('/\D+/', '', $phone));

        $existing = Guest::query()
            ->where('email', $email)
            ->orWhere('duplicate_group_hash', $duplicateHash)
            ->first();

        if ($existing) {
            $existing->update([
                'first_name' => $guestData['first_name'] ?? $existing->first_name,
                'last_name' => $guestData['last_name'] ?? $existing->last_name,
                'phone' => $phone ?: $existing->phone,
                'nationality' => $guestData['nationality'] ?? $existing->nationality,
            ]);

            return $existing;
        }

        $guest = Guest::create([
            'user_id' => $actor && $actor->hasRole('guest') ? $actor->id : null,
            'first_name' => $guestData['first_name'],
            'last_name' => $guestData['last_name'],
            'email' => $email,
            'phone' => $phone ?: null,
            'nationality' => $guestData['nationality'] ?? null,
            'corporate_account_name' => $guestData['corporate_account_name'] ?? null,
            'preferences' => $guestData['preferences'] ?? ['pillow' => 'Goose down', 'floor' => 'High'],
            'duplicate_group_hash' => $duplicateHash,
        ]);

        LoyaltyAccount::create([
            'guest_id' => $guest->id,
            'membership_number' => 'AUR-MEM-'.str_pad((string) $guest->id, 5, '0', STR_PAD_LEFT),
            'tier' => 'ivory',
            'points_balance' => 500,
            'lifetime_points' => 500,
            'last_activity_at' => now(),
        ]);

        return $guest;
    }

    private function generateBookingReference(): string
    {
        $year = now()->format('Y');
        $seq = Booking::withTrashed()->count() + 1;

        return sprintf('AUR-%s-%04d-%s', $year, $seq, strtoupper(Str::random(3)));
    }
}
