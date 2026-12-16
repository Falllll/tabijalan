<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_endpoints', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('agency_id')->constrained('agencies')->cascadeOnDelete();
            $table->string('url', 2048);
            // Encrypted at rest with APP_KEY (Laravel's "encrypted" cast); shown to the agency once.
            $table->text('secret');
            $table->json('events');
            $table->timestamp('disabled_at')->nullable();
            $table->timestamps();

            $table->index('agency_id');
        });

        Schema::create('webhook_deliveries', function (Blueprint $table): void {
            $table->uuid('id')->primary(); // also the X-Event-Id
            $table->foreignUuid('webhook_endpoint_id')->constrained('webhook_endpoints')->cascadeOnDelete();
            $table->string('event', 64);
            $table->json('payload');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->unsignedSmallInteger('last_status')->nullable();
            $table->string('last_error', 512)->nullable();
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();

            $table->index(['delivered_at', 'next_attempt_at']);
        });

        // Every attempt, successful or not.
        Schema::create('webhook_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('webhook_delivery_id')->constrained('webhook_deliveries')->cascadeOnDelete();
            $table->unsignedSmallInteger('attempt');
            $table->unsignedSmallInteger('status')->nullable();
            $table->string('error', 512)->nullable();
            $table->unsignedInteger('duration_ms');
            $table->timestamp('attempted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_attempts');
        Schema::dropIfExists('webhook_deliveries');
        Schema::dropIfExists('webhook_endpoints');
    }
};
