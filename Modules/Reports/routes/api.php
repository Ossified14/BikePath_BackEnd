<?php

use Illuminate\Support\Facades\Route;
use Modules\Reports\Http\Controllers\ReportController;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::apiResource('reports', ReportController::class)->except(['destroy']);

    Route::patch('/reports/{report}/verify', [ReportController::class, 'verify'])
        ->middleware('role:admin')
        ->name('reports.verify');
});
