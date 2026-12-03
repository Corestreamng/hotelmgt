<?php

namespace App\Domain\Reservations\Models;

use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Housekeeping\Models\MaintenanceTicket;
use App\Domain\Shared\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'room_type_id',
        'number',
        'floor',
        'wing',
        'status',
        'occupancy_status',
        'is_smoking',
        'features',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_smoking' => 'boolean',
            'features' => 'array',
        ];
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function bookingRooms(): HasMany
    {
        return $this->hasMany(BookingRoom::class);
    }

    public function housekeepingTasks(): HasMany
    {
        return $this->hasMany(HousekeepingTask::class);
    }

    public function maintenanceTickets(): HasMany
    {
        return $this->hasMany(MaintenanceTicket::class);
    }
}
