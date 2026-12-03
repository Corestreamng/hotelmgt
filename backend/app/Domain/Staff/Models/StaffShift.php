<?php

namespace App\Domain\Staff\Models;

use App\Domain\Shared\Traits\HasUuid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StaffShift extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'user_id',
        'department',
        'shift_date',
        'start_time',
        'end_time',
        'status',
        'attendance_in_at',
        'attendance_out_at',
        'handover_notes',
        'performance_score',
        'target_notes',
    ];

    protected function casts(): array
    {
        return [
            'shift_date' => 'date',
            'attendance_in_at' => 'datetime',
            'attendance_out_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
