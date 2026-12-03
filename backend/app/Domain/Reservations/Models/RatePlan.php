<?php

namespace App\Domain\Reservations\Models;

use App\Domain\Shared\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RatePlan extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'code',
        'name',
        'description',
        'type',
        'discount_percent',
        'multiplier',
        'min_nights',
        'max_nights',
        'promo_code',
        'valid_from',
        'valid_to',
        'weekend_only',
        'is_refundable',
        'cancellation_hours',
        'cancellation_fee_percent',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'discount_percent' => 'decimal:2',
            'multiplier' => 'decimal:3',
            'valid_from' => 'date',
            'valid_to' => 'date',
            'weekend_only' => 'boolean',
            'is_refundable' => 'boolean',
            'cancellation_fee_percent' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function rates(): HasMany
    {
        return $this->hasMany(Rate::class);
    }
}
