<?php

namespace App\Domain\Billing\Models;

use App\Domain\Shared\Traits\HasUuid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NightAudit extends Model
{
    use HasUuid;

    protected $fillable = [
        'uuid',
        'audit_date',
        'closed_by_user_id',
        'rooms_occupied',
        'occupancy_rate',
        'adr',
        'revpar',
        'room_revenue',
        'fnb_revenue',
        'spa_revenue',
        'gateway_settled_total',
        'pos_settled_total',
        'transfer_settled_total',
        'recorded_payments_total',
        'variance_amount',
        'status',
        'summary',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'audit_date' => 'date',
            'occupancy_rate' => 'decimal:2',
            'adr' => 'decimal:2',
            'revpar' => 'decimal:2',
            'room_revenue' => 'decimal:2',
            'fnb_revenue' => 'decimal:2',
            'spa_revenue' => 'decimal:2',
            'gateway_settled_total' => 'decimal:2',
            'pos_settled_total' => 'decimal:2',
            'transfer_settled_total' => 'decimal:2',
            'recorded_payments_total' => 'decimal:2',
            'variance_amount' => 'decimal:2',
            'summary' => 'array',
            'closed_at' => 'datetime',
        ];
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by_user_id');
    }
}
