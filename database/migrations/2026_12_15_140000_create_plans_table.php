<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('agency_id')->constrained('agencies')->cascadeOnDelete();
            $table->string('idempotency_key', 128)->nullable();
            $table->string('external_ref', 64)->nullable();
            $table->foreignUuid('region_id')->constrained('regions')->restrictOnDelete();
            $table->json('request');
            $table->char('request_hash', 64);
            $table->string('locale', 8);
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedSmallInteger('travellers');
            $table->char('currency', 3);
            $table->unsignedBigInteger('cost_minor');
            $table->unsignedBigInteger('selling_price_minor');
            $table->unsignedBigInteger('margin_minor');
            $table->unsignedBigInteger('budget_minor');
            $table->boolean('over_budget')->default(false);
            $table->string('risk_level', 8)->nullable(); // null = not assessed (until M3)
            $table->json('cities'); // chosen cities with score and reasons
            $table->timestamp('quote_valid_until');
            $table->string('status', 16)->default('quoted');
            $table->timestamps();

            $table->unique(['agency_id', 'idempotency_key']);
            $table->index(['agency_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
