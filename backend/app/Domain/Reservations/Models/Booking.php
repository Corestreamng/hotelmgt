<?php

namespace App\Domain\Reservations\Models;

use App\Domain\Billing\Models\Folio;
use App\Domain\Billing\Models\Payment;
use App\Domain\Dining\Models\Order;
use App\Domain\Dining\Models\ServicesBooking;
use App\Domain\Shared\Traits\HasUuid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'reference',
        'guest_id',
        'rate_plan_id',
        'group_block_id',
        'source',
        'external_reference',
        'status',
        'check_in_date',
        'check_out_date',
        'nights',
        'adults',
        'children',
        'special_requests',
        'pre_arrival_sent_at',
        'digital_check_in_completed_at',
        'arrival_time',
        'wakeup_call_at',
        'checked_in_at',
        'checked_out_at',
        'cancelled_at',
        'cancellation_fee',
        'cancellation_reason',
        'digital_key_code',
        'extras',
        'promo_code',
        'currency',
        'total_room_amount',
        'total_extras_amount',
        'tax_amount',
        'service_charge_amount',
        'total_amount',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'check_in_date' => 'date',
            'check_out_date' => 'date',
            'pre_arrival_sent_at' => 'datetime',
            'digital_check_in_completed_at' => 'datetime',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'extras' => 'array',
            'cancellation_fee' => 'decimal:2',
            'total_room_amount' => 'decimal:2',
            'total_extras_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'service_charge_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function ratePlan(): BelongsTo
    {
        return $this->belongsTo(RatePlan::class);
    }

    public function groupBlock(): BelongsTo
    {
        return $this->belongsTo(GroupBlock::class);
    }

    public function conciergeServices(): HasMany
    {
        return $this->hasMany(ConciergeService::class);
    }

    public function bookingRooms(): HasMany
    {
        return $this->hasMany(BookingRoom::class);
    }

    public function folios(): HasMany
    {
        return $this->hasMany(Folio::class);
    }

    public function primaryFolio(): HasOne
    {
        return $this->hasOne(Folio::class)->where('folio_type', 'guest');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function serviceBookings(): HasMany
    {
        return $this->hasMany(ServicesBooking::class);
    }

    public function conciergeMessages(): HasMany
    {
        return $this->hasMany(ConciergeMessage::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
