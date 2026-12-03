<?php

namespace App\Domain\Shared\Services;

use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\RoomType;

interface ChannelManagerInterface
{
    public function channelCode(): string;

    public function pushInventory(RoomType $roomType, string $fromDate, string $toDate, int $availableCount): array;

    public function pushRate(RoomType $roomType, string $fromDate, string $toDate, float $rate): array;

    public function syncInboundReservations(): array;

    public function acknowledgeBooking(Booking $booking): array;
}
