<?php

namespace App\Domain\Housekeeping\Models;

use App\Domain\Shared\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryItem extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'sku',
        'name',
        'category',
        'unit',
        'current_stock',
        'reorder_level',
        'unit_cost',
        'department',
        'supplier_name',
        'supplier_email',
        'last_restocked_at',
    ];

    protected function casts(): array
    {
        return [
            'current_stock' => 'decimal:2',
            'reorder_level' => 'decimal:2',
            'unit_cost' => 'decimal:2',
            'last_restocked_at' => 'datetime',
        ];
    }

    public function isLowStock(): bool
    {
        return (float) $this->current_stock <= (float) $this->reorder_level;
    }
}
