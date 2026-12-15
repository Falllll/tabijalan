<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('plan_day_id')->constrained('plan_days')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('kind', 16);
            $table->string('title');
            $table->foreignUuid('attraction_id')->nullable()->constrained('attractions')->nullOnDelete();
            $table->unsignedBigInteger('cost_minor')->default(0);
            $table->char('currency', 3);
            $table->string('price_source', 16)->default('simulated');

            $table->unique(['plan_day_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_items');
    }
};
