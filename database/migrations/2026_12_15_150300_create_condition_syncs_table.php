<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per external feed: when it last worked and last failed, so readers can tell
        // "no alerts" (feed fine, nothing near) from "unknown" (feed never answered).
        Schema::create('condition_syncs', function (Blueprint $table): void {
            $table->string('feed', 32)->primary();
            $table->timestamp('succeeded_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->string('last_error', 512)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('condition_syncs');
    }
};
