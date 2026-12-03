<?php

namespace App\Domain\Housekeeping\Models;

use App\Domain\Shared\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EngineeringAsset extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'asset_code',
        'name',
        'category',
        'location',
        'manufacturer',
        'serial_number',
        'status',
        'last_serviced_at',
        'next_service_due_at',
        'reading_metric',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'last_serviced_at' => 'date',
            'next_service_due_at' => 'date',
        ];
    }
}
