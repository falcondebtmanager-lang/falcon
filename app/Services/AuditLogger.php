<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * The single entry point for audit logging.
 * Never put debtor personal data in $metadata: IDs, counts and field NAMES only.
 */
class AuditLogger
{
    public function log(string $action, ?Model $subject = null, array $metadata = [], ?User $actor = null): AuditLog
    {
        $actor ??= Auth::user();

        return AuditLog::create([
            'user_id' => $actor?->id,
            'client_id' => $actor?->client_id ?? $subject?->client_id ?? null,
            'action' => $action,
            'auditable_type' => $subject ? $subject::class : null,
            'auditable_id' => $subject?->getKey(),
            'ip_address' => Request::ip(),
            'user_agent' => substr((string) Request::userAgent(), 0, 500),
            'metadata' => $metadata ?: null,
            'created_at' => now(),
        ]);
    }
}
