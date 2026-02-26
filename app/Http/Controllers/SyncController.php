<?php

namespace App\Http\Controllers;

use App\Enums\AuditLogStatus;
use App\Http\Requests\SyncRequest;
use App\Services\AuditLogService;
use App\Services\SyncService;
use Illuminate\Http\JsonResponse;

class SyncController extends Controller
{
    public function __construct(private readonly AuditLogService $auditService)
    {
    }

    public function sync(SyncRequest $request, SyncService $syncService): JsonResponse
    {
        try {
            $result = $syncService->sync($request->validated());

            $this->auditService->log(
                message: "Sync processed: {$result['communities']} communities, {$result['farmers']} farmers, " . count($result['failures']) . " failures",
                metadata: ['failures' => $result['failures']]
            );

            return $this->success($result, "Sync processing completed", 207);

        } catch (\Exception $e) {
            $this->auditService->log(
                status: AuditLogStatus::ERROR,
                message: $e->getMessage(),
                metadata: ['stack_trace' => $e->getTraceAsString()]
            );

            return $this->error('An unexpected error occurred during synchronization.', 500);
        }
    }
}
