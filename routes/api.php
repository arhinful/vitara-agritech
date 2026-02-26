<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\CommunityController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SyncController;

Route::prefix('v1')->group(function () {
    Route::post('sync', [SyncController::class, 'sync']);
    Route::get('communities', [CommunityController::class, 'index']);
    Route::get('farmers', [CommunityController::class, 'farmers']);
    Route::get('audit-logs', [AuditLogController::class, 'index']);
});
