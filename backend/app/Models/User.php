<?php

namespace App\Models;

use App\Domain\Reservations\Models\Guest;
use App\Domain\Shared\Traits\HasUuid;
use App\Domain\Staff\Models\StaffShift;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, HasUuid, Notifiable, SoftDeletes;

    protected string $guard_name = 'web';

    protected $fillable = [
        'uuid',
        'name',
        'email',
        'phone',
        'locale',
        'currency',
        'department',
        'avatar_key',
        'password',
        'two_factor_enabled',
        'two_factor_secret',
        'two_factor_confirmed_at',
        'last_active_at',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_enabled' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_confirmed_at' => 'datetime',
            'last_active_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function guestProfile(): HasOne
    {
        return $this->hasOne(Guest::class);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(StaffShift::class);
    }

    public function isStaff(): bool
    {
        return $this->hasAnyRole([
            'front_desk', 'housekeeping', 'restaurant',
            'maintenance', 'accountant', 'manager', 'admin',
        ]);
    }
}
