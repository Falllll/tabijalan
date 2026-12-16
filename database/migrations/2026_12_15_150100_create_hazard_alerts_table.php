<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hazard_alerts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('source', 32);
            $table->string('external_id', 64);
            $table->string('type', 32);
            $table->string('level', 8);
            $table->string('title');
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->unsignedInteger('affected_radius_km')->default(150);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->string('url', 512)->nullable();
            $table->timestamp('fetched_at');
            $table->timestamps();

            $table->unique(['source', 'external_id']);
            $table->index(['starts_at', 'ends_at']);
            $table->index(['latitude', 'longitude']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hazard_alerts');
    }
};
