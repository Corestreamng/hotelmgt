<?php

namespace App\Domain\Housekeeping\Models;

use App\Domain\Shared\Traits\HasUuid;
use App\Domain\Staff\Models\Property;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnergyReading extends Model
{
    use HasUuid;

    protected $fillable = [
        'uuid',
        'property_id',
        'reading_date',
        'solar_kwh',
        'grid_kwh',
        'water_liters',
        'recycled_water_liters',
        'eco_suites_count',
        'carbon_offset_kg',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'reading_date' => 'date',
            'solar_kwh' => 'decimal:2',
            'grid_kwh' => 'decimal:2',
            'carbon_offset_kg' => 'decimal:2',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
