<?php

namespace App\Domain\Cms\Models;

use App\Domain\Shared\Traits\HasUuid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmsBlock extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'page_slug',
        'section_key',
        'eyebrow',
        'title',
        'subtitle',
        'body',
        'cta_label',
        'cta_url',
        'image_key',
        'secondary_image_key',
        'meta_json',
        'is_published',
        'updated_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'meta_json' => 'array',
            'is_published' => 'boolean',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }
}
