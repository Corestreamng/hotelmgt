<?php

namespace App\Domain\Dining\Models;

use App\Domain\Shared\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MenuItem extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'outlet_id',
        'category',
        'name',
        'description',
        'price',
        'currency',
        'prep_time_minutes',
        'dietary_tags',
        'image_key',
        'is_available',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'dietary_tags' => 'array',
            'is_available' => 'boolean',
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }
}
