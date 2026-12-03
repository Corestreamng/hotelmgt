<?php

namespace App\Domain\Shared\Services;

use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\RoomType;
use Illuminate\Support\Str;

/**
 * OTA Channel Manager sandbox adapter for ARI distribution and reservation sync.
 */
class SandboxChannelManagerAdapter implements ChannelManagerInterface
{
    public function __construct(private readonly string $channel = 'booking_com') {}

    public function channelCode(): string
    {
        return $this->channel;
    }

    public function pushInventory(RoomType $roomType, string $fromDate, string $toDate, int $availableCount): array
    {
        return [
            'status' => 'synced',
            'mode' => 'sandbox_ari',
            'channel' => $this->channel,
            'room_type' => $roomType->slug,
            'window' => "{$fromDate}..{$toDate}",
            'allotment' => $availableCount,
            'sync_id' => 'CM-'.strtoupper(Str::random(10)),
            'synced_at' => now()->toIso8601String(),
        ];
    }

    public function pushRate(RoomType $roomType, string $fromDate, string $toDate, float $rate): array
    {
        return [
            'status' => 'synced',
            'mode' => 'sandbox_ari',
            'channel' => $this->channel,
            'room_type' => $roomType->slug,
            'window' => "{$fromDate}..{$toDate}",
            'rate' => $rate,
            'sync_id' => 'CMR-'.strtoupper(Str::random(10)),
            'synced_at' => now()->toIso8601String(),
        ];
    }

    public function syncInboundReservations(): array
    {
        return [
            'channel' => $this->channel,
            'imported_count' => 0,
            'checked_at' => now()->toIso8601String(),
        ];
    }

    public function acknowledgeBooking(Booking $booking): array
    {
        return [
            'status' => 'acknowledged',
            'channel' => $this->channel,
            'booking_reference' => $booking->reference,
            'external_reference' => $booking->external_reference ?? strtoupper($this->channel).'-'.Str::random(8),
        ];
    }
}
