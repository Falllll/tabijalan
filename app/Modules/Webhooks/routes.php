<?php

declare(strict_types=1);

use App\Modules\Webhooks\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// Loaded by WebhooksServiceProvider under the /v1 prefix and the "api" middleware group.
Route::middleware(['auth:sanctum', 'throttle:agency', 'abilities:webhooks:manage'])->group(function (): void {
    Route::get('/webhooks', [WebhookController::class, 'index'])->name('webhooks.index');
    Route::post('/webhooks', [WebhookController::class, 'store'])->name('webhooks.store');
    Route::delete('/webhooks/{id}', [WebhookController::class, 'destroy'])->whereUuid('id')->name('webhooks.destroy');
    Route::post('/webhooks/{id}/test', [WebhookController::class, 'test'])->whereUuid('id')->name('webhooks.test');
});
