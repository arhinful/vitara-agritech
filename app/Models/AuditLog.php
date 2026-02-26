<?php

namespace App\Models;

use App\Enums\AuditLogStatus;
use App\Enums\AuditLogType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'request_id',
        'ip_address',
        'url',
        'log_type',
        'request_payload',
        'metadata',
        'status',
        'message',
    ];

    protected function casts(): array
    {
        return [
            'request_payload' => 'array',
            'metadata' => 'array',
            'status' => AuditLogStatus::class,
            'log_type' => AuditLogType::class,
        ];
    }
}
