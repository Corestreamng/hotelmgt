<?php

namespace App\Domain\Reservations\Services;

use App\Domain\Billing\Services\FolioService;
use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\BookingRoom;
use App\Domain\Reservations\Models\Room;
use App\Domain\Shared\Services\AuditService;
use App\Domain\Shared\Services\NotificationService;
use App\Domain\Shared\Support\HotelConfig;
use App\Events\RoomStatusUpdated;
use App\Events\ServiceQueueUpdated;
use App\Jobs\SendGuestCommunicationJob;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FrontDeskService
{
    public function __construct(
        private readonly AvailabilityService $availabilityService,
        private readonly FolioService $folioService,
        private readonly AuditService $auditService,
        private readonly NotificationService $notifications
    ) {}

    public function checkIn(Booking $booking, ?int $roomId, ?User $actor = null, bool $earlyCheckIn = false): Booking
    {
        return DB::transaction(function () use ($booking, $roomId, $actor, $earlyCheckIn) {
            if (! in_array($booking->status, ['confirmed', 'pending_payment'], true)) {
                throw ValidationException::withMessages([
                    'status' => ['Only confirmed bookings can be checked in.'],
                ]);
            }

            $bookingRoom = $booking->bookingRooms()->firstOrFail();
            $targetRoom = $roomId
                ? Room::lockForUpdate()->findOrFail($roomId)
                : Room::lockForUpdate()->find($bookingRoom->room_id);

            if (! $targetRoom || ! in_array($targetRoom->status, ['clean', 'inspected'], true)) {
                throw ValidationException::withMessages([
                    'room_id' => ['Selected room must be clean or inspected before check-in.'],
                ]);
            }

            if ($targetRoom->occupancy_status === 'occupied') {
                throw ValidationException::withMessages([
                    'room_id' => ["Room {$targetRoom->number} is currently occupied."],
                ]);
            }

            $keyCode = strtoupper(Str::random(3)).'-'.random_int(1000, 9999);

            $bookingRoom->update([
                'room_id' => $targetRoom->id,
                'status' => 'checked_in',
            ]);

            $targetRoom->update([
                'occupancy_status' => 'occupied',
            ]);

            $booking->update([
                'status' => 'checked_in',
                'checked_in_at' => now(),
                'digital_key_code' => $keyCode,
            ]);

            if ($earlyCheckIn && $booking->primaryFolio) {
                $this->folioService->addCharge(
                    $booking->primaryFolio,
                    'early_checkin',
                    "Early check-in privilege (Room {$targetRoom->number})",
                    1,
                    45000,
                    $actor,
                    $booking->id
                );
            }

            event(new RoomStatusUpdated($targetRoom));

            $this->auditService->record(
                'checkin',
                $booking,
                ['status' => 'confirmed'],
                ['status' => 'checked_in', 'room' => $targetRoom->number, 'digital_key_code' => $keyCode],
                'Front desk check-in',
                $actor?->id
            );

            $this->notifications->notifyRole(
                'housekeeping',
                'occupancy',
                "Room {$targetRoom->number} Occupied",
                "Guest {$booking->guest->full_name} checked in. Turndown schedule activated.",
                '/staff/housekeeping'
            );

            if ($booking->guest->user) {
                $this->notifications->send(
                    $booking->guest->user,
                    'checkin',
                    "Welcome to Maison Aurelia — Suite {$targetRoom->number}",
                    "Your digital key code is {$keyCode}. Enjoy your stay.",
                    "/guest/stays/{$booking->uuid}"
                );
            }

            return $booking->fresh(['guest', 'bookingRooms.room', 'bookingRooms.roomType', 'primaryFolio.items']);
        });
    }

    public function moveRoom(Booking $booking, int $newRoomId, string $reason, ?User $actor = null): Booking
    {
        return DB::transaction(function () use ($booking, $newRoomId, $reason, $actor) {
            $bookingRoom = $booking->bookingRooms()->firstOrFail();
            $oldRoom = $bookingRoom->room;
            $newRoom = Room::lockForUpdate()->findOrFail($newRoomId);

            if (! in_array($newRoom->status, ['clean', 'inspected'], true) || $newRoom->occupancy_status === 'occupied') {
                throw ValidationException::withMessages([
                    'room_id' => ['Target room must be vacant and clean/inspected.'],
                ]);
            }

            if ($oldRoom) {
                $oldRoom->update([
                    'occupancy_status' => 'vacant',
                    'status' => 'dirty',
                ]);
                event(new RoomStatusUpdated($oldRoom));

                $task = HousekeepingTask::create([
                    'room_id' => $oldRoom->id,
                    'booking_id' => $booking->id,
                    'task_type' => 'checkout_clean',
                    'priority' => 'high',
                    'status' => 'pending',
                    'checklist' => $this->defaultHousekeepingChecklist(),
                    'due_at' => now()->addMinutes(45),
                ]);
                event(new ServiceQueueUpdated('housekeeping', $task->uuid, $task->status, $booking->id));
            }

            $newRoom->update([
                'occupancy_status' => $booking->status === 'checked_in' ? 'occupied' : 'reserved',
            ]);
            event(new RoomStatusUpdated($newRoom));

            $bookingRoom->update([
                'moved_from_room_id' => $oldRoom?->id,
                'room_id' => $newRoom->id,
                'status' => $booking->status === 'checked_in' ? 'checked_in' : 'assigned',
            ]);

            $this->auditService->record(
                'update',
                $booking,
                ['room' => $oldRoom?->number],
                ['room' => $newRoom->number],
                "Room move: {$reason}",
                $actor?->id
            );

            return $booking->fresh(['guest', 'bookingRooms.room', 'bookingRooms.roomType', 'primaryFolio.items']);
        });
    }

    public function extendStay(Booking $booking, string $newCheckOutDate, ?User $actor = null): Booking
    {
        return DB::transaction(function () use ($booking, $newCheckOutDate, $actor) {
            $oldEnd = $booking->check_out_date->copy();
            $newEnd = Carbon::parse($newCheckOutDate)->startOfDay();

            if ($newEnd->lte($oldEnd)) {
                throw ValidationException::withMessages([
                    'check_out_date' => ['New check-out date must be after current check-out date.'],
                ]);
            }

            $extraNights = $oldEnd->diffInDays($newEnd);
            $bookingRoom = $booking->bookingRooms()->firstOrFail();

            $conflictExists = BookingRoom::query()
                ->where('room_id', $bookingRoom->room_id)
                ->where('booking_id', '!=', $booking->id)
                ->whereHas('booking', function ($q) use ($oldEnd, $newEnd) {
                    $q->whereIn('status', ['pending_payment', 'confirmed', 'checked_in'])
                        ->where('check_in_date', '<', $newEnd->toDateString())
                        ->where('check_out_date', '>', $oldEnd->toDateString());
                })
                ->exists();

            if ($conflictExists) {
                throw ValidationException::withMessages([
                    'check_out_date' => ['Assigned room has an upcoming reservation during the requested extension.'],
                ]);
            }

            $booking->update([
                'check_out_date' => $newEnd->toDateString(),
                'nights' => $booking->nights + $extraNights,
            ]);

            if ($booking->primaryFolio) {
                $this->folioService->addCharge(
                    $booking->primaryFolio,
                    'room_charge',
                    "Stay extension ({$extraNights} additional night(s))",
                    $extraNights,
                    (float) $bookingRoom->nightly_rate,
                    $actor,
                    $booking->id
                );
            }

            $this->auditService->record(
                'update',
                $booking,
                ['check_out_date' => $oldEnd->toDateString()],
                ['check_out_date' => $newEnd->toDateString(), 'extra_nights' => $extraNights],
                'Stay extended',
                $actor?->id
            );

            return $booking->fresh(['guest', 'bookingRooms.room', 'primaryFolio.items']);
        });
    }

    public function checkOut(
        Booking $booking,
        ?User $actor = null,
        ?string $overrideReason = null,
        bool $lateCheckOut = false
    ): Booking {
        return DB::transaction(function () use ($booking, $actor, $overrideReason, $lateCheckOut) {
            if ($booking->status !== 'checked_in') {
                throw ValidationException::withMessages([
                    'status' => ['Only checked-in stays can be checked out.'],
                ]);
            }

            $folio = $booking->primaryFolio()->lockForUpdate()->firstOrFail();

            if ($lateCheckOut) {
                $this->folioService->addCharge(
                    $folio,
                    'late_checkout',
                    'Late check-out charge',
                    1,
                    55000,
                    $actor,
                    $booking->id
                );
                $folio->refresh();
            }

            $this->folioService->recalculateTotals($folio);
            $folio->refresh();

            // Cashless control: check-out blocked when balance > 0 unless manager/admin overrides with reason
            if ((float) $folio->balance > 0.01) {
                $canOverride = $actor && $actor->can('folios.override_checkout');
                if (! $canOverride || empty(trim((string) $overrideReason))) {
                    throw ValidationException::withMessages([
                        'balance' => [
                            "Check-out blocked: Folio {$folio->folio_number} has an outstanding balance of {$folio->currency} ".number_format((float) $folio->balance, 2).'. Settle via card or verified transfer, or obtain manager approval with a recorded reason.',
                        ],
                    ]);
                }

                $folio->update([
                    'status' => $folio->folio_type === 'corporate_city_ledger' ? 'city_ledger_open' : 'closed_with_override',
                    'checkout_override_by' => $actor->id,
                    'checkout_override_reason' => $overrideReason,
                ]);

                $this->auditService->record(
                    'override',
                    $folio,
                    ['balance' => $folio->balance, 'status' => 'open'],
                    ['status' => $folio->status, 'override_reason' => $overrideReason],
                    $overrideReason,
                    $actor->id
                );
            } else {
                $folio->update(['status' => 'settled']);
            }

            $booking->update([
                'status' => 'checked_out',
                'checked_out_at' => now(),
            ]);

            foreach ($booking->bookingRooms as $br) {
                $br->update(['status' => 'checked_out']);
                if ($br->room) {
                    $br->room->update([
                        'occupancy_status' => 'vacant',
                        'status' => 'dirty',
                    ]);
                    event(new RoomStatusUpdated($br->room));

                    $task = HousekeepingTask::create([
                        'room_id' => $br->room->id,
                        'booking_id' => $booking->id,
                        'task_type' => 'checkout_clean',
                        'priority' => 'high',
                        'status' => 'pending',
                        'checklist' => $this->defaultHousekeepingChecklist(),
                        'due_at' => now()->addMinutes(60),
                    ]);
                    event(new ServiceQueueUpdated('housekeeping', $task->uuid, $task->status, $booking->id));
                }
            }

            // Award loyalty points (1 point per 1,000 NGN spent)
            $loyalty = $booking->guest->loyaltyAccount;
            if ($loyalty) {
                $earned = (int) floor(((float) $folio->total_payments) / 1000);
                $loyalty->points_balance += $earned;
                $loyalty->lifetime_points += $earned;
                $loyalty->last_activity_at = now();
                $loyalty->recalculateTier();
                $loyalty->save();
            }

            $this->auditService->record(
                'checkout',
                $booking,
                ['status' => 'checked_in'],
                ['status' => 'checked_out', 'folio_status' => $folio->status],
                $overrideReason ?? 'Standard check-out completed',
                $actor?->id
            );

            if ($booking->guest->user) {
                $this->notifications->send(
                    $booking->guest->user,
                    'checkout',
                    "Thank You for Staying at Maison Aurelia ({$booking->reference})",
                    'Your folio is closed and your post-stay reflection & complimentary rebooking privilege await.',
                    "/guest/stays/{$booking->uuid}"
                );
            }

            SendGuestCommunicationJob::dispatch(
                $booking->guest->user_id,
                'survey',
                $booking->guest->email,
                $booking->guest->phone,
                "Your Reflections on Stay {$booking->reference}",
                "Dear {$booking->guest->first_name},\n\nThank you for departing ".HotelConfig::propertyName().'. We would value a brief moment of your impressions in our Guest Sanctuary, along with your 15% return privilege code AURELIA15.',
                HotelConfig::propertyName().": Thank you for staying with us ({$booking->reference}). Share your feedback in the Guest Portal.",
                'Share Stay Impressions',
                url("/guest/stays/{$booking->uuid}")
            );

            return $booking->fresh(['guest', 'bookingRooms.room', 'primaryFolio.items', 'primaryFolio.receipts']);
        });
    }

    public function overrideBookingRate(Booking $booking, float $newNightlyRate, string $reason, User $approver): Booking
    {
        if (! $approver->can('admin.rates') && ! $approver->can('folios.discount')) {
            throw ValidationException::withMessages(['approver' => ['Manager approval is required for rate overrides.']]);
        }

        return DB::transaction(function () use ($booking, $newNightlyRate, $reason, $approver) {
            $bookingRoom = $booking->bookingRooms()->firstOrFail();
            $beforeRate = (float) $bookingRoom->nightly_rate;
            $beforeTotal = (float) $booking->total_room_amount;

            $bookingRoom->update(['nightly_rate' => $newNightlyRate]);
            $newRoomSubtotal = round($newNightlyRate * $booking->nights, 2);
            $booking->update(['total_room_amount' => $newRoomSubtotal]);

            if ($booking->primaryFolio) {
                $delta = round($newRoomSubtotal - $beforeTotal, 2);
                if (abs($delta) > 0.01) {
                    if ($delta < 0) {
                        $this->folioService->applyDiscount($booking->primaryFolio, abs($delta), "Rate override: {$reason}", $approver);
                    } else {
                        $this->folioService->addCharge($booking->primaryFolio, 'room_charge', "Rate override adjustment: {$reason}", 1, $delta, $approver, $booking->id);
                    }
                }
            }

            $this->auditService->record(
                'override',
                $booking,
                ['nightly_rate' => $beforeRate, 'total_room_amount' => $beforeTotal],
                ['nightly_rate' => $newNightlyRate, 'total_room_amount' => $newRoomSubtotal],
                $reason,
                $approver->id
            );

            return $booking->fresh(['bookingRooms.room', 'primaryFolio.items']);
        });
    }

    public function markNoShow(Booking $booking, ?User $actor = null): Booking
    {
        return DB::transaction(function () use ($booking, $actor) {
            if (! in_array($booking->status, ['confirmed', 'pending_payment'], true)) {
                throw ValidationException::withMessages(['status' => ['Booking is not eligible for no-show.']]);
            }

            $booking->update(['status' => 'no_show']);
            foreach ($booking->bookingRooms as $br) {
                if ($br->room && $br->room->occupancy_status === 'reserved') {
                    $br->room->update(['occupancy_status' => 'vacant']);
                    event(new RoomStatusUpdated($br->room));
                }
            }

            $this->auditService->record('update', $booking, ['status' => 'confirmed'], ['status' => 'no_show'], 'Marked no-show at front desk', $actor?->id);

            return $booking->fresh();
        });
    }

    private function defaultHousekeepingChecklist(): array
    {
        return [
            ['item' => 'Strip & replace crisp Egyptian cotton linens', 'done' => false],
            ['item' => 'Sanitize marble bath, rain shower & brass fixtures', 'done' => false],
            ['item' => 'Replenish botanical amenities & minibar inventory', 'done' => false],
            ['item' => 'Vacuum rugs, dust millwork & inspect balcony glass', 'done' => false],
            ['item' => 'Verify thermostat, lighting scenes & espresso bar', 'done' => false],
        ];
    }
}
