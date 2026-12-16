<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_points', function (Blueprint $table): void {
            $table->id();
            $table->string('route_key', 128); // flight:CGK-KIX, transport:kyoto-tokyo, hotel:kyoto:mid
            $table->date('travel_date');
            $table->unsignedBigInteger('price_minor');
            $table->char('currency', 3);
            $table->timestamp('observed_at');
            $table->string('source', 16)->default('simulated');
            // Simulator state: the formula price this series walks around, and the walk factor (10000 = 1.0).
            $table->unsignedBigInteger('base_minor');
            $table->unsignedInteger('walk_bps')->default(10000);

            $table->index(['route_key', 'travel_date', 'observed_at']);
            $table->index('travel_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_points');
    }
};
