<?php

namespace App\Services;

use App\Models\ActivityLog;

class ActivityLogger
{
    public static ?int $defaultUserId = null;

    public static function log(string $action, string $module, ?int $recordId, string $description, ?string $userName = null, ?array $oldData = null, ?array $newData = null, ?int $userId = null): void
    {
        $request = request();
        $ip = $request->ip();

        ActivityLog::create([
            'user_id' => $userId ?? self::$defaultUserId,
            'user_name' => $userName ? mb_substr($userName, 0, 100) : 'System',
            'action' => strtoupper($action),
            'module' => $module,
            'record_id' => $recordId,
            'description' => $description,
            'old_data' => $oldData,
            'new_data' => $newData,
            'ip_address' => $ip ? mb_substr(in_array($ip, ['::1', '::ffff:127.0.0.1'], true) ? '127.0.0.1' : $ip, 0, 50) : null,
            'user_agent' => $request->userAgent() ? mb_substr($request->userAgent(), 0, 255) : null,
        ]);
    }
}
