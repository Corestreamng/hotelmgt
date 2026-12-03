<?php

namespace App\Domain\Dining\Models;

use App\Domain\Billing\Models\Folio;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\Guest;
use App\Domain\Shared\Traits\HasUuid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServicesBooking extends Model
{
    use HasUuid, SoftDeletes;

    protected $table = 'services_bookings';

    protected $fillable = [
        'uuid',
        'reference',
        'outlet_id',
        'booking_id',
        'folio_id',
        'guest_id',
        'service_name',
        'category',
        'therapist_or_resource',
        'scheduled_date',
        'start_time',
        'end_time',
        'participants',
        'setup_style',
        'av_requirements',
        'catering_menu',
        'status',
        'price',
        'deposit_amount',
        'charge_method',
        'notes',
        'beo_notes',
        'assigned_staff_id',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'price' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function folio(): BelongsTo
    {
        return $this->belongsTo(Folio::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_staff_id');
    }
}
