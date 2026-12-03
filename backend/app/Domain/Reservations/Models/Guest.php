<?php

namespace App\Domain\Reservations\Models;

use App\Domain\Billing\Models\Folio;
use App\Domain\Shared\Traits\HasUuid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Guest extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'user_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'nationality',
        'id_type',
        'id_number_encrypted',
        'id_document_path',
        'date_of_birth',
        'address',
        'vip_tier',
        'is_vip',
        'corporate_account_name',
        'corporate_tax_id',
        'preferences',
        'notes',
        'duplicate_group_hash',
    ];

    protected $hidden = [
        'id_number_encrypted',
        'id_document_path',
    ];

    protected function casts(): array
    {
        return [
            'id_number_encrypted' => 'encrypted',
            'date_of_birth' => 'date',
            'is_vip' => 'boolean',
            'preferences' => 'array',
        ];
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function folios(): HasMany
    {
        return $this->hasMany(Folio::class);
    }

    public function loyaltyAccount(): HasOne
    {
        return $this->hasOne(LoyaltyAccount::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}
