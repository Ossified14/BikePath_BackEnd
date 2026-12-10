<?php

use Illuminate\Support\Facades\Route;
use Modules\Routes\Http\Controllers\RouteController;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::apiResource('routes', RouteController::class);
});
