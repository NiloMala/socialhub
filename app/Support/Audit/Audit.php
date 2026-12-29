<?php

namespace App\Support\Audit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Audit
{
    /** Nunca envie senha, token ou credencial em $metadata. */
    public static function record(
        string $action,
        ?string $userId = null,
        ?string $organizationId = null,
        ?Model $subject = null,
        array $metadata = [],
    ): void {
        $request = request();

        AuditLog::create([
            'action' => $action,
            'user_id' => $userId,
            'organization_id' => $organizationId,
            'subject_type' => $subject ? Str::snake(class_basename($subject)) : null,
            'subject_id' => $subject?->getKey(),
            'metadata' => $metadata ?: null,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, '') ?: null,
            'request_id' => $request->attributes->get('request_id'),
        ]);
    }
}
