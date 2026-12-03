<?php

namespace App\Domain\Reservations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class BookingRoom extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'booking_id',
        'room_type_id',
        'room_id',
        'nightly_rate',
        'guests_count',
        'status',
        'moved_from_room_id',
    ];

    protected function casts(): array
    {
        return [
            'nightly_rate' => 'decimal:2',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function movedFromRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'moved_from_room_id');
    }
}
