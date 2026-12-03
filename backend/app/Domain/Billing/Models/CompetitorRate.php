<?php

namespace App\Domain\Billing\Models;

use App\Domain\Shared\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;

class CompetitorRate extends Model
{
    use HasUuid;

    protected $fillable = [
        'uuid',
        'competitor_name',
        'room_category_label',
        'observed_date',
        'our_rate',
        'competitor_rate',
        'source',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'observed_date' => 'date',
            'our_rate' => 'decimal:2',
            'competitor_rate' => 'decimal:2',
        ];
    }
}
