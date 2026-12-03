<?php

namespace App\Domain\Billing\Models;

use App\Domain\Reservations\Models\Booking;
use App\Domain\Shared\Traits\HasUuid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Receipt extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'receipt_number',
        'payment_id',
        'folio_id',
        'booking_id',
        'issued_by_user_id',
        'subtotal',
        'tax_amount',
        'service_charge_amount',
        'total_paid',
        'currency',
        'payment_method',
        'payment_reference',
        'pdf_path',
        'verification_hash',
        'print_count',
        'last_reprinted_at',
        'last_reprinted_by_user_id',
        'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'service_charge_amount' => 'decimal:2',
            'total_paid' => 'decimal:2',
            'last_reprinted_at' => 'datetime',
            'issued_at' => 'datetime',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function folio(): BelongsTo
    {
        return $this->belongsTo(Folio::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by_user_id');
    }
}
