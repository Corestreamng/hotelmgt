<?php

namespace App\Domain\Billing\Models;

use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\Guest;
use App\Domain\Shared\Traits\HasUuid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Folio extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'folio_number',
        'booking_id',
        'guest_id',
        'folio_type',
        'corporate_account',
        'status',
        'subtotal',
        'tax_total',
        'service_charge_total',
        'discount_total',
        'total_charges',
        'total_payments',
        'balance',
        'currency',
        'checkout_override_by',
        'checkout_override_reason',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'service_charge_total' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'total_charges' => 'decimal:2',
            'total_payments' => 'decimal:2',
            'balance' => 'decimal:2',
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

    public function items(): HasMany
    {
        return $this->hasMany(FolioItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function overrideApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checkout_override_by');
    }
}
