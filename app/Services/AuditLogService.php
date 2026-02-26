<?php

namespace App\Services;
use App\Enums\AuditLogType;
use App\Enums\AuditLogStatus;
use App\Models\AuditLog;
use Illuminate\Support\Str;

class AuditLogService
{
    public static function log(
        ?AuditLogType $logType = AuditLogType::ACTION,
        ?AuditLogStatus $status = AuditLogStatus::SUCCESS,
        ?string $message = null,
        ?array $metadata = []
    ): void {
        AuditLog::create([
            'request_id' => request()->attributes->get('request_id') ?? Str::uuid()->toString(),
            'request_payload' => request()->all(),
            'status' => $status,
            'log_type' => $logType,
            'message' => $message,
            'ip_address' => request()->ip(),
            'url' => request()->fullUrl(),
            'metadata' => $metadata,
        ]);
    }
}
