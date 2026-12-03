<?php

namespace App\Domain\Reservations\Models;

use App\Domain\Shared\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class GroupBlock extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'block_code',
        'name',
        'organization_name',
        'contact_email',
        'contact_phone',
        'room_type_id',
        'rooms_allocated',
        'rooms_picked_up',
        'agreed_nightly_rate',
        'check_in_date',
        'check_out_date',
        'cutoff_date',
        'billing_instruction',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'agreed_nightly_rate' => 'decimal:2',
            'check_in_date' => 'date',
            'check_out_date' => 'date',
            'cutoff_date' => 'date',
        ];
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
