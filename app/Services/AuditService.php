<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditService
{
    public static function log(
        string $action,
        string $description,
        ?Model $subject = null,
        array $metadata = [],
        ?int $companyId = null,
        ?int $userId = null,
    ): AuditLog {
        $resolvedCompanyId = $companyId ?? TenantContext::id() ?? Auth::user()?->company_id;
        $resolvedUserId = $userId ?? Auth::id();

        return AuditLog::create([
            'company_id'     => $resolvedCompanyId,
            'user_id'        => $resolvedUserId,
            'action'         => $action,
            'auditable_type' => $subject ? $subject::class : null,
            'auditable_id'   => $subject?->getKey(),
            'description'    => $description,
            'metadata'       => $metadata ?: null,
            'ip_address'     => Request::ip(),
            'user_agent'     => Request::userAgent(),
            'created_at'     => now(),
        ]);
    }
}
