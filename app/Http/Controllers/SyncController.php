<?php

namespace App\Http\Controllers;

use App\Enums\AuditLogStatus;
use App\Http\Requests\SyncRequest;
use App\Services\AuditLogService;
use App\Services\SyncService;
use Illuminate\Http\JsonResponse;
use Dedoc\Scramble\Attributes\Response;

class SyncController extends Controller
{
    public function __construct(private readonly AuditLogService $auditService)
    {
    }

    /**
     * Synchronize offline data.
     * 
     * Handles bulk upsert of communities and farmers. Uses external_id for deduplication 
     * and implements Last-Write-Wins logic based on updated_at.
     */
    #[Response(
        status: 207,
        description: 'Sync processing completed',
        type: 'array{success: bool, message: string, data: array{communities: int, farmers: int, failures: list<array{external_id: string, error: string}>}}'
    )]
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
