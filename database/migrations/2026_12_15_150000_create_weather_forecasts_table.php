<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weather_forecasts', function (Blueprint $table): void {
            $table->foreignUuid('destination_id')->constrained('destinations')->cascadeOnDelete();
            // The local calendar date in the destination's time zone.
            $table->date('date');
            $table->decimal('temp_max_c', 4, 1)->nullable();
            $table->decimal('temp_min_c', 4, 1)->nullable();
            $table->unsignedSmallInteger('precip_probability')->nullable();
            $table->unsignedSmallInteger('weather_code')->nullable();
            $table->timestamp('fetched_at');
            // Set when a refresh failed after this row was stored: the row is the last known forecast.
            $table->boolean('stale')->default(false);

            $table->primary(['destination_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weather_forecasts');
    }
};
