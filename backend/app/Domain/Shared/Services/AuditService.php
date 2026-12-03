<?php

namespace App\Domain\Shared\Services;

use App\Domain\Staff\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditService
{
    public function record(
        string $action,
        Model|string $auditable,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null,
        ?int $userId = null
    ): AuditLog {
        $type = $auditable instanceof Model ? $auditable::class : $auditable;
        $id = $auditable instanceof Model ? $auditable->getKey() : null;

        return AuditLog::create([
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'auditable_type' => $type,
            'auditable_id' => $id,
            'before_values' => $before,
            'after_values' => $after,
            'reason' => $reason,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'created_at' => now(),
        ]);
    }
}
