<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Seeded protests and closures (demo data until a real advisory feed exists).
        Schema::create('advisories', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('region_id')->constrained('regions')->cascadeOnDelete();
            $table->foreignUuid('destination_id')->nullable()->constrained('destinations')->cascadeOnDelete();
            $table->string('type', 32);
            $table->string('level', 8);
            $table->string('title');
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->unsignedInteger('radius_km')->default(25);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->string('source_note');
            $table->timestamps();

            $table->index(['starts_at', 'ends_at']);
            $table->index('region_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advisories');
    }
};
