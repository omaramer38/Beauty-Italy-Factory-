<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AuditLogger
{
    public static function log(
        ?Request $request,
        string $action,
        string $entityType,
        string $entityId,
        string $summary,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?array $actorOverride = null
    ): void {
        $user = $request?->user();

        $userId = $actorOverride['id'] ?? $user?->id;
        $userName = $actorOverride['name'] ?? $user?->name ?? 'System';
        $userRole = $actorOverride['role'] ?? $user?->role ?? 'System';

        DB::table('audit_logs')->insert([
            'user_id' => $userId,
            'user_name' => mb_substr($userName, 0, 120),
            'user_role' => mb_substr($userRole, 0, 64),
            'action' => mb_substr($action, 0, 80),
            'entity_type' => mb_substr($entityType, 0, 64),
            'entity_id' => mb_substr($entityId, 0, 100),
            'summary' => mb_substr($summary, 0, 255),
            'old_values' => $oldValues !== null ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
            'new_values' => $newValues !== null ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent() ? mb_substr($request->userAgent(), 0, 255) : null,
            'created_at' => now(),
        ]);
    }

    public static function clearDashboardCache(): void
    {
        Cache::forget('erp_dashboard_summary');
    }
}
