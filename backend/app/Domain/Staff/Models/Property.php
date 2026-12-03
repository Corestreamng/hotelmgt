<?php

namespace App\Domain\Staff\Models;

use App\Domain\Shared\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Property extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'code',
        'name',
        'city',
        'country',
        'currency',
        'rooms_count',
        'status',
        'is_flagship',
        'address',
        'phone',
    ];

    protected function casts(): array
    {
        return [
            'is_flagship' => 'boolean',
        ];
    }
}
