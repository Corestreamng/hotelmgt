<?php

namespace App\Domain\Dining\Models;

use App\Domain\Billing\Models\Folio;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\Guest;
use App\Domain\Reservations\Models\Room;
use App\Domain\Shared\Traits\HasUuid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use InvalidArgumentException;

class Order extends Model
{
    use HasUuid, SoftDeletes;

    public const ALLOWED_CHARGE_METHODS = [
        'room_folio',
        'card_pos',
        'card_online',
        'bank_transfer',
    ];

    protected $fillable = [
        'uuid',
        'order_number',
        'outlet_id',
        'booking_id',
        'folio_id',
        'room_id',
        'guest_id',
        'table_number',
        'order_type',
        'status',
        'charge_method',
        'subtotal',
        'tax_amount',
        'service_charge_amount',
        'total_amount',
        'notes',
        'placed_by_user_id',
        'handled_by_user_id',
        'kitchen_started_at',
        'ready_at',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'service_charge_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'kitchen_started_at' => 'datetime',
            'ready_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $order) {
            if (! in_array($order->charge_method, self::ALLOWED_CHARGE_METHODS, true)) {
                throw new InvalidArgumentException("Unsupported charge method [{$order->charge_method}]. Cash is not accepted.");
            }
        });
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function folio(): BelongsTo
    {
        return $this->belongsTo(Folio::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function placedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'placed_by_user_id');
    }
}
