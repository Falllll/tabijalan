<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('destinations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('region_id')->constrained('regions')->restrictOnDelete();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('timezone', 64);
            $table->decimal('latitude', 9, 6);
            $table->decimal('longitude', 9, 6);
            $table->char('airport_code', 3);
            $table->foreign('airport_code')->references('code')->on('airports')->restrictOnDelete();
            $table->json('tags');
            $table->json('best_months');
            $table->json('daily_cost_minor');
            $table->json('climate_normals');
            $table->timestamps();

            $table->index('region_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('destinations');
    }
};
