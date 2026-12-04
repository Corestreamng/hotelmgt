<?php

namespace App\Domain\Cms\Models;

use App\Domain\Shared\Traits\HasUuid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmsCollection extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'collection_type',
        'slug',
        'title',
        'subtitle',
        'category_label',
        'description',
        'price',
        'duration_label',
        'capacity_label',
        'badge_or_code',
        'image_key',
        'meta_json',
        'sort_order',
        'is_published',
        'updated_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'meta_json' => 'array',
            'is_published' => 'boolean',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }
}
