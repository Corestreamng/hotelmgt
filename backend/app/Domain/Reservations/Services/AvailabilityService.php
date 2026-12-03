<?php

namespace App\Domain\Reservations\Services;

use App\Domain\Reservations\Models\BookingRoom;
use App\Domain\Reservations\Models\Rate;
use App\Domain\Reservations\Models\RatePlan;
use App\Domain\Reservations\Models\Room;
use App\Domain\Reservations\Models\RoomType;
use App\Domain\Shared\Support\HotelConfig;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

class AvailabilityService
{
    public function search(
        string $checkIn,
        string $checkOut,
        int $adults = 2,
        int $children = 0,
        ?string $promoCode = null,
        ?string $ratePlanCode = null
    ): Collection {
        $start = Carbon::parse($checkIn)->startOfDay();
        $end = Carbon::parse($checkOut)->startOfDay();
        $nights = max(1, $start->diffInDays($end));

        $roomTypes = RoomType::query()
            ->where('max_adults', '>=', $adults)
            ->whereRaw('(max_adults + max_children) >= ?', [$adults + $children])
            ->orderBy('sort_order')
            ->get();

        $ratePlan = $this->resolveRatePlan($nights, $promoCode, $ratePlanCode);

        return $roomTypes->map(function (RoomType $roomType) use ($start, $end, $nights, $ratePlan) {
            if ($this->isClosedOrMinStayViolated($roomType, $ratePlan, $start, $end, $nights)) {
                return null;
            }

            $availableRooms = $this->getAvailablePhysicalRooms($roomType->id, $start, $end);
            $bookedCount = $this->countBookedRoomsForType($roomType->id, $start, $end);
            $totalSellable = Room::query()
                ->where('room_type_id', $roomType->id)
                ->where('status', '!=', 'out_of_order')
                ->count();

            $remainingInventory = max(0, $totalSellable - $bookedCount);
            $pricing = $this->calculateStayPricing($roomType, $start, $end, $ratePlan);

            return [
                'room_type' => $roomType,
                'available_count' => min($remainingInventory, $availableRooms->count()),
                'available_rooms' => $availableRooms->values(),
                'rate_plan' => $ratePlan,
                'nights' => $nights,
                'nightly_breakdown' => $pricing['breakdown'],
                'average_nightly_rate' => $pricing['average_nightly_rate'],
                'room_subtotal' => $pricing['room_subtotal'],
                'tax_amount' => $pricing['tax_amount'],
                'service_charge_amount' => $pricing['service_charge_amount'],
                'total_amount' => $pricing['total_amount'],
                'currency' => $roomType->currency,
            ];
        })->filter(fn (?array $item) => $item !== null && $item['available_count'] > 0)->values();
    }

    public function validateStayRestrictions(RoomType $roomType, RatePlan $ratePlan, Carbon $start, Carbon $end, int $nights): ?string
    {
        if ($nights < $ratePlan->min_nights) {
            return "Selected rate plan requires at least {$ratePlan->min_nights} night(s).";
        }
        if ($ratePlan->max_nights !== null && $nights > $ratePlan->max_nights) {
            return "Selected rate plan allows at most {$ratePlan->max_nights} night(s).";
        }
        if ($ratePlan->weekend_only && ! in_array($start->dayOfWeekIso, [5, 6], true)) {
            return 'Selected weekend rate plan requires a Friday or Saturday arrival.';
        }

        $rates = Rate::query()
            ->where('room_type_id', $roomType->id)
            ->where('rate_plan_id', $ratePlan->id)
            ->get();

        foreach ($rates as $rate) {
            if ($rate->closed_to_arrival && $this->dateMatchesRateWindow($start, $rate)) {
                return "Check-in is closed on {$start->toDateString()} for this rate plan.";
            }
            if ($rate->closed_to_departure && $this->dateMatchesRateWindow($end, $rate)) {
                return "Check-out is closed on {$end->toDateString()} for this rate plan.";
            }
            if ($rate->min_stay > 1 && $this->dateMatchesRateWindow($start, $rate) && $nights < $rate->min_stay) {
                return "Minimum stay of {$rate->min_stay} night(s) applies for {$start->toDateString()}.";
            }
        }

        return null;
    }

    private function isClosedOrMinStayViolated(RoomType $roomType, RatePlan $ratePlan, Carbon $start, Carbon $end, int $nights): bool
    {
        return $this->validateStayRestrictions($roomType, $ratePlan, $start, $end, $nights) !== null;
    }

    private function dateMatchesRateWindow(Carbon $date, Rate $rate): bool
    {
        $afterStart = ! $rate->start_date || $date->gte($rate->start_date);
        $beforeEnd = ! $rate->end_date || $date->lte($rate->end_date);

        return $afterStart && $beforeEnd;
    }

    public function getAvailablePhysicalRooms(int $roomTypeId, Carbon $start, Carbon $end, bool $lockForUpdate = false): Collection
    {
        $occupiedRoomIds = BookingRoom::query()
            ->whereNotNull('room_id')
            ->whereHas('booking', function ($query) use ($start, $end) {
                $query->whereIn('status', ['pending_payment', 'confirmed', 'checked_in'])
                    ->where('check_in_date', '<', $end->toDateString())
                    ->where('check_out_date', '>', $start->toDateString());
            })
            ->pluck('room_id');

        $query = Room::query()
            ->where('room_type_id', $roomTypeId)
            ->where('status', '!=', 'out_of_order')
            ->whereNotIn('id', $occupiedRoomIds)
            ->orderByRaw("CASE status WHEN 'inspected' THEN 1 WHEN 'clean' THEN 2 ELSE 3 END")
            ->orderBy('number');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->get();
    }

    public function countBookedRoomsForType(int $roomTypeId, Carbon $start, Carbon $end, bool $lockForUpdate = false): int
    {
        $query = BookingRoom::query()
            ->where('room_type_id', $roomTypeId)
            ->whereHas('booking', function ($q) use ($start, $end) {
                $q->whereIn('status', ['pending_payment', 'confirmed', 'checked_in'])
                    ->where('check_in_date', '<', $end->toDateString())
                    ->where('check_out_date', '>', $start->toDateString());
            });

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->count();
    }

    public function resolveRatePlan(int $nights, ?string $promoCode = null, ?string $ratePlanCode = null): RatePlan
    {
        if ($promoCode) {
            $promo = RatePlan::query()
                ->where('promo_code', strtoupper(trim($promoCode)))
                ->where('is_active', true)
                ->where(fn ($q) => $q->whereNull('valid_from')->orWhereDate('valid_from', '<=', today()))
                ->where(fn ($q) => $q->whereNull('valid_to')->orWhereDate('valid_to', '>=', today()))
                ->where('min_nights', '<=', $nights)
                ->first();
            if ($promo) {
                return $promo;
            }
        }

        if ($ratePlanCode) {
            $explicit = RatePlan::query()
                ->where('code', $ratePlanCode)
                ->where('is_active', true)
                ->first();
            if ($explicit) {
                return $explicit;
            }
        }

        if ($nights >= 5) {
            $extended = RatePlan::query()
                ->where('type', 'length_of_stay')
                ->where('min_nights', '<=', $nights)
                ->where('is_active', true)
                ->orderByDesc('discount_percent')
                ->first();
            if ($extended) {
                return $extended;
            }
        }

        return RatePlan::query()->where('code', 'BAR')->first()
            ?? RatePlan::query()->where('is_active', true)->firstOrFail();
    }

    public function calculateStayPricing(RoomType $roomType, Carbon $start, Carbon $end, RatePlan $ratePlan): array
    {
        $nights = max(1, $start->diffInDays($end));
        $period = CarbonPeriod::create($start, $end->copy()->subDay());
        $breakdown = [];
        $roomSubtotal = 0.0;

        $seasonalRates = Rate::query()
            ->where('room_type_id', $roomType->id)
            ->where('rate_plan_id', $ratePlan->id)
            ->get();

        foreach ($period as $nightDate) {
            $base = (float) $roomType->base_rate;

            $override = $seasonalRates->first(function (Rate $rate) use ($nightDate) {
                $afterStart = ! $rate->start_date || $nightDate->gte($rate->start_date);
                $beforeEnd = ! $rate->end_date || $nightDate->lte($rate->end_date);

                return $afterStart && $beforeEnd;
            });

            if ($override) {
                $nightly = (float) $override->price;
            } else {
                $nightly = $base * (float) $ratePlan->multiplier;
                if ($ratePlan->discount_percent > 0) {
                    $nightly *= (1 - ((float) $ratePlan->discount_percent / 100));
                }
                // Friday & Saturday weekend premium (+12% on standard flexible rates)
                if (in_array($nightDate->dayOfWeekIso, [5, 6], true) && $ratePlan->type === 'standard') {
                    $nightly *= 1.12;
                }
            }

            $nightly = round($nightly, 2);
            $roomSubtotal += $nightly;
            $breakdown[] = [
                'date' => $nightDate->toDateString(),
                'rate' => $nightly,
                'is_weekend' => in_array($nightDate->dayOfWeekIso, [5, 6], true),
            ];
        }

        $taxRate = HotelConfig::taxRate();
        $serviceRate = HotelConfig::serviceChargeRate();
        $taxAmount = round($roomSubtotal * $taxRate, 2);
        $serviceAmount = round($roomSubtotal * $serviceRate, 2);

        return [
            'breakdown' => $breakdown,
            'average_nightly_rate' => round($roomSubtotal / $nights, 2),
            'room_subtotal' => round($roomSubtotal, 2),
            'tax_amount' => $taxAmount,
            'service_charge_amount' => $serviceAmount,
            'total_amount' => round($roomSubtotal + $taxAmount + $serviceAmount, 2),
        ];
    }
}
