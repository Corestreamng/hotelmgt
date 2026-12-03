<?php

namespace App\Domain\Housekeeping\Models;

use App\Domain\Reservations\Models\Guest;
use App\Domain\Reservations\Models\Room;
use App\Domain\Shared\Traits\HasUuid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LostAndFoundItem extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'item_code',
        'room_id',
        'guest_id',
        'description',
        'location_found',
        'found_by_user_id',
        'found_at',
        'storage_location',
        'status',
        'claimed_by_name',
        'claimed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'found_at' => 'datetime',
            'claimed_at' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function foundBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'found_by_user_id');
    }
}
