<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogger
{
    private const SENSITIVE_KEYS = [
        'authorization',
        'credential',
        'current_password',
        'password',
        'password_confirmation',
        'remember_token',
        'secret',
        'token',
    ];

    public static function log(
        Request $request,
        string $action,
        string $module,
        string $description,
        ?string $referenceType = null,
        ?int $referenceId = null,
        array $payload = [],
    ): ActivityLog {
        return ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => $action,
            'module' => $module,
            'description' => $description,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'payload' => self::sanitize($payload),
        ]);
    }

    private static function sanitize(array $payload): array
    {
        $clean = [];

        foreach ($payload as $key => $value) {
            $normalizedKey = strtolower((string) $key);

            if (self::isSensitiveKey($normalizedKey)) {
                continue;
            }

            $clean[$key] = is_array($value) ? self::sanitize($value) : $value;
        }

        return $clean;
    }

    private static function isSensitiveKey(string $key): bool
    {
        foreach (self::SENSITIVE_KEYS as $sensitiveKey) {
            if ($key === $sensitiveKey || str_contains($key, $sensitiveKey)) {
                return true;
            }
        }

        return false;
    }
}
