<?php

use Illuminate\Support\Facades\Route;
use Modules\Routes\Http\Controllers\RouteController;

Route::middleware(['auth:sanctum', 'role:user'])->group(function (): void {
    Route::apiResource('routes', RouteController::class);

    Route::patch('/routes/{route}/publish', [RouteController::class, 'publish'])
        ->name('routes.publish');
});
