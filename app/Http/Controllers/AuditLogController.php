<?php

namespace App\Http\Controllers;

use App\Http\Resources\AuditLogResource;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Dedoc\Scramble\Attributes\Response;

class AuditLogController extends Controller
{
    /**
     * List all audit logs.
     * 
     * Returns a paginated history of system requests and actions.
     */
    #[Response(
        type: 'array{success: bool, message: string, data: \App\Http\Resources\AuditLogResource[], meta: array{current_page: int, from: int, last_page: int, path: string, per_page: int, to: int, total: int}, links: array{first: string, last: string, prev: ?string, next: ?string}}'
    )]
    public function index(): JsonResponse
    {
        $logs = AuditLog::latest()->paginate(20);
        return $this->success(AuditLogResource::collection($logs));
    }
}
