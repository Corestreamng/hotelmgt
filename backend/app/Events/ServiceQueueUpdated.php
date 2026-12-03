<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ServiceQueueUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly string $queue,
        public readonly string $uuid,
        public readonly string $status,
        public readonly ?int $bookingId = null
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel("hotel.queue.{$this->queue}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'queue.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'queue' => $this->queue,
            'uuid' => $this->uuid,
            'status' => $this->status,
            'booking_id' => $this->bookingId,
        ];
    }
}
