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
            // Saved plans are monitored: the selling price the last price webhook (or the save) was based on.
            $table->unsignedBigInteger('monitored_price_minor')->nullable();
            $table->timestamp('last_checked_at')->nullable();

            // Monitoring and list filters.
            $table->index(['status', 'start_date']);
            $table->index(['agency_id', 'external_ref']);
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->dropIndex(['status', 'start_date']);
            $table->dropIndex(['agency_id', 'external_ref']);
            $table->dropColumn(['monitored_price_minor', 'last_checked_at']);
        });
    }
};
