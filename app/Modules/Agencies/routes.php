<?php

declare(strict_types=1);

use App\Modules\Agencies\Http\Controllers\UsageController;
use Illuminate\Support\Facades\Route;

// Loaded by AgenciesServiceProvider under the /v1 prefix and the "api" middleware group.
Route::middleware(['auth:sanctum', 'throttle:agency', 'abilities:usage:read'])->group(function (): void {
    Route::get('/usage', UsageController::class)->name('usage.show');
});
