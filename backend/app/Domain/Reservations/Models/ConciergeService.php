<?php

namespace App\Domain\Reservations\Models;

use App\Domain\Shared\Traits\HasUuid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ConciergeService extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'ticket_number',
        'booking_id',
        'guest_id',
        'service_type',
        'flight_number',
        'vehicle_assigned',
        'driver_name',
        'luggage_count',
        'tag_numbers',
        'scheduled_at',
        'pickup_location',
        'dropoff_location',
        'status',
        'fee_amount',
        'notes',
        'assigned_user_id',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'fee_amount' => 'decimal:2',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }
}
