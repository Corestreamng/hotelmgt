<?php

namespace App\Domain\Cms\Models;

use App\Domain\Shared\Traits\HasUuid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmsMediaAsset extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'asset_key',
        'title',
        'alt_text',
        'category',
        'file_path',
        'public_url',
        'mime_type',
        'width',
        'height',
        'size_bytes',
        'uploaded_by_user_id',
    ];

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }
}
