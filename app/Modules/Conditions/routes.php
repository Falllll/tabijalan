<?php

declare(strict_types=1);

use App\Modules\Conditions\Http\Controllers\ConditionsController;
use Illuminate\Support\Facades\Route;

// Loaded by ConditionsServiceProvider under the /v1 prefix and the "api" middleware group.
Route::middleware(['auth:sanctum', 'throttle:agency', 'abilities:catalogue:read'])->group(function (): void {
    Route::get('/conditions', ConditionsController::class)->name('conditions.index');
});
