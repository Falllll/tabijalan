<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usage_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('agency_id')->constrained('agencies')->cascadeOnDelete();
            $table->string('endpoint', 64); // route name, e.g. plans.store
            $table->unsignedSmallInteger('status');
            $table->unsignedInteger('duration_ms');
            $table->timestamp('created_at');

            $table->index(['agency_id', 'created_at']);
        });

        // Events older than 30 days, rolled up per agency, day and endpoint.
        Schema::create('usage_daily', function (Blueprint $table): void {
            $table->foreignUuid('agency_id')->constrained('agencies')->cascadeOnDelete();
            $table->date('date');
            $table->string('endpoint', 64);
            $table->unsignedInteger('requests');
            $table->unsignedInteger('errors');
            $table->unsignedBigInteger('total_duration_ms');

            $table->primary(['agency_id', 'date', 'endpoint']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usage_daily');
        Schema::dropIfExists('usage_events');
    }
};
