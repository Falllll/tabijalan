<?php

declare(strict_types=1);

use App\Modules\Planning\Http\Controllers\PlanController;
use App\Modules\Planning\Http\Middleware\RequireIdempotencyKey;
use Illuminate\Support\Facades\Route;

// Loaded by PlanningServiceProvider under the /v1 prefix and the "api" middleware group.
Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/plans', [PlanController::class, 'store'])
        ->middleware(['abilities:plans:write', RequireIdempotencyKey::class])
        ->name('plans.store');

    Route::get('/plans/{id}', [PlanController::class, 'show'])
        ->middleware('abilities:plans:read')
        ->whereUuid('id')
        ->name('plans.show');
});
