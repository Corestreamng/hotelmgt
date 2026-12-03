<?php

namespace App\Domain\Billing\Models;

use App\Domain\Reservations\Models\Booking;
use App\Domain\Shared\Traits\HasUuid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use InvalidArgumentException;

class Payment extends Model
{
    use HasUuid, SoftDeletes;

    public const ALLOWED_METHODS = [
        'card_online',
        'card_pos',
        'bank_transfer',
        'gateway_link',
    ];

    protected $fillable = [
        'uuid',
        'folio_id',
        'booking_id',
        'payment_reference',
        'idempotency_key',
        'gateway',
        'method',
        'amount',
        'currency',
        'status',
        'virtual_account_number',
        'virtual_account_bank',
        'virtual_account_reference',
        'gateway_transaction_id',
        'gateway_payload',
        'verified_by_user_id',
        'verified_at',
        'verification_notes',
        'manager_approved_by',
        'manager_approval_reason',
        'cashier_user_id',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'gateway_payload' => 'array',
            'verified_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $payment) {
            if (! in_array($payment->method, self::ALLOWED_METHODS, true)) {
                throw new InvalidArgumentException("Unsupported payment method [{$payment->method}]. Hotel operates strictly cashless.");
            }
        });
    }

    public function folio(): BelongsTo
    {
        return $this->belongsTo(Folio::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(Receipt::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_user_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }
}
