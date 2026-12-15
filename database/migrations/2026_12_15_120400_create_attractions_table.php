<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attractions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->string('name');
            $table->json('tags');
            $table->boolean('is_indoor')->default(false);
            $table->unsignedSmallInteger('duration_minutes');
            $table->unsignedInteger('ticket_minor')->default(0);
            $table->string('photo_query');
            $table->timestamps();

            // Attractions have no slug; the seeder upserts by destination + name.
            $table->unique(['destination_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attractions');
    }
};
