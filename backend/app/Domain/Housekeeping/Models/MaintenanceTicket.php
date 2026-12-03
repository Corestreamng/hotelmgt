<?php

namespace App\Domain\Housekeeping\Models;

use App\Domain\Reservations\Models\Room;
use App\Domain\Shared\Traits\HasUuid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaintenanceTicket extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'ticket_number',
        'room_id',
        'location_label',
        'reported_by_user_id',
        'assigned_to_user_id',
        'title',
        'description',
        'category',
        'priority',
        'status',
        'blocks_room',
        'sla_due_at',
        'photo_paths',
        'resolution_notes',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'blocks_room' => 'boolean',
            'sla_due_at' => 'datetime',
            'photo_paths' => 'array',
            'resolved_at' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by_user_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }
}
