<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_days', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('plan_id')->constrained('plans')->cascadeOnDelete();
            $table->unsignedSmallInteger('day_number');
            $table->date('date');
            $table->foreignUuid('destination_id')->constrained('destinations')->restrictOnDelete();
            // Snapshot, so a saved quote reads the same even if the catalogue is edited later.
            $table->string('destination_slug');
            $table->string('destination_name');
            $table->string('risk_level', 8)->nullable(); // null = not assessed (until M3)
            $table->json('weather')->nullable();
            $table->json('flags');
            $table->text('summary');

            $table->unique(['plan_id', 'day_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_days');
    }
};
