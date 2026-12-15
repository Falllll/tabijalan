<?php

declare(strict_types=1);

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

// Prefixed with /v1 in bootstrap/app.php.
Route::get('/health', HealthController::class)->name('health');
