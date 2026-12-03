<?php

namespace App\Domain\Billing\Models;

use App\Domain\Shared\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;

class DepartmentBudget extends Model
{
    use HasUuid;

    protected $fillable = [
        'uuid',
        'department',
        'source_type_group',
        'period_month',
        'budgeted_revenue',
        'budgeted_expense',
    ];

    protected function casts(): array
    {
        return [
            'budgeted_revenue' => 'decimal:2',
            'budgeted_expense' => 'decimal:2',
        ];
    }
}
