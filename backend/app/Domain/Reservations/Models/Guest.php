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
        'id_document_uploaded_at',
        'date_of_birth',
        'anniversary_date',
        'address',
        'vip_tier',
        'is_vip',
        'incognito',
        'corporate_account_name',
        'corporate_tax_id',
        'preferences',
        'allergies',
        'notes',
        'duplicate_group_hash',
    ];

    protected $hidden = [
        'id_number_encrypted',
        'id_document_path',
    ];

    protected $appends = [
        'id_document_uploaded',
    ];

    protected function casts(): array
    {
        return [
            'id_number_encrypted' => 'encrypted',
            'id_document_uploaded_at' => 'datetime',
            'date_of_birth' => 'date',
            'anniversary_date' => 'date',
            'is_vip' => 'boolean',
            'incognito' => 'boolean',
            'preferences' => 'array',
            'allergies' => 'array',
        ];
    }

    public function getIdDocumentUploadedAttribute(): bool
    {
        return ! empty($this->id_document_path);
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
