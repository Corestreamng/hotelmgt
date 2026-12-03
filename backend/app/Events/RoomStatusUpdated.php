<?php

namespace App\Events;

use App\Domain\Reservations\Models\Room;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RoomStatusUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly Room $room) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('hotel.operations'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'room.status.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->room->id,
            'uuid' => $this->room->uuid,
            'number' => $this->room->number,
            'floor' => $this->room->floor,
            'status' => $this->room->status,
            'occupancy_status' => $this->room->occupancy_status,
        ];
    }
}
