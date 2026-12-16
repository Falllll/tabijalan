<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            // Which budget-fitting step applied (DESIGN §3 step 6), and the tier and city count used.
            $table->json('budget_fit')->nullable();
        });

        // Previous totals of a plan, one row per reprice.
        Schema::create('plan_quotes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('plan_id')->constrained('plans')->cascadeOnDelete();
            $table->char('currency', 3);
            $table->unsignedBigInteger('cost_minor');
            $table->unsignedBigInteger('selling_price_minor');
            $table->unsignedBigInteger('margin_minor');
            $table->boolean('over_budget');
            $table->string('risk_level', 8)->nullable();
            $table->timestamp('quoted_at');
            $table->timestamp('quote_valid_until');
            $table->timestamp('replaced_at');

            $table->index(['plan_id', 'replaced_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_quotes');

        Schema::table('plans', function (Blueprint $table): void {
            $table->dropColumn('budget_fit');
        });
    }
};
