<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use Illuminate\Support\Facades\Schema;

class AuditLogService
{
    public static function record(?int $actorUserId, ?string $actorRole, string $action, ?string $targetType = null, $targetId = null, array $meta = []): void
    {
        try {
            if (!Schema::hasTable('admin_audit_logs')) {
                return;
            }

            AdminAuditLog::create([
                'actor_user_id' => $actorUserId,
                'actor_role' => $actorRole,
                'action' => $action,
                'target_type' => $targetType,
                'target_id' => is_numeric($targetId) ? (int) $targetId : null,
                'meta' => $meta ?: null,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
