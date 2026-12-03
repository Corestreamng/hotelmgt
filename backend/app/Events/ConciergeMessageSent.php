<?php

namespace App\Events;

use App\Domain\Reservations\Models\ConciergeMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ConciergeMessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly ConciergeMessage $message, public readonly string $bookingUuid) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("stay.{$this->bookingUuid}"),
            new PrivateChannel('staff.front-desk'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'concierge.message';
    }
}
