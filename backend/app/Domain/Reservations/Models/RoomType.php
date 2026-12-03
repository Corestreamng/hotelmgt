<?php

namespace App\Domain\Reservations\Models;

use App\Domain\Shared\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RoomType extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'slug',
        'name',
        'subtitle',
        'description',
        'max_adults',
        'max_children',
        'size_sqm',
        'bed_configuration',
        'base_rate',
        'currency',
        'amenities',
        'image_keys',
        'is_featured',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'base_rate' => 'decimal:2',
            'amenities' => 'array',
            'image_keys' => 'array',
            'is_featured' => 'boolean',
        ];
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function rates(): HasMany
    {
        return $this->hasMany(Rate::class);
    }
}
