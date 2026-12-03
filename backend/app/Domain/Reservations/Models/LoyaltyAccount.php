<?php

namespace App\Domain\Reservations\Models;

use App\Domain\Shared\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LoyaltyAccount extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'guest_id',
        'membership_number',
        'tier',
        'points_balance',
        'lifetime_points',
        'last_activity_at',
    ];

    protected function casts(): array
    {
        return [
            'last_activity_at' => 'datetime',
        ];
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function recalculateTier(): void
    {
        $this->tier = match (true) {
            $this->lifetime_points >= 50000 => 'patron',
            $this->lifetime_points >= 20000 => 'obsidian',
            $this->lifetime_points >= 5000 => 'champagne',
            default => 'ivory',
        };
    }
}
