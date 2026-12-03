<?php

namespace App\Domain\Housekeeping\Models;

use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\Room;
use App\Domain\Shared\Traits\HasUuid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class HousekeepingTask extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'room_id',
        'booking_id',
        'task_type',
        'priority',
        'status',
        'assigned_to_user_id',
        'inspected_by_user_id',
        'checklist',
        'linen_notes',
        'minibar_restock',
        'lost_and_found_notes',
        'due_at',
        'started_at',
        'completed_at',
        'inspected_at',
    ];

    protected function casts(): array
    {
        return [
            'checklist' => 'array',
            'minibar_restock' => 'array',
            'due_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'inspected_at' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by_user_id');
    }
}
