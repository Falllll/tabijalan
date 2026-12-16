<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('airports', function (Blueprint $table): void {
            // Scheduled international passenger flights (arrivals from abroad must use one).
            $table->boolean('is_international')->default(false);
            // Ground-connected area (rail/road network). Different zones = a domestic flight.
            $table->string('transport_zone', 32)->nullable();
        });

        Schema::table('destinations', function (Blueprint $table): void {
            $table->string('transport_zone', 32)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('destinations', function (Blueprint $table): void {
            $table->dropColumn('transport_zone');
        });

        Schema::table('airports', function (Blueprint $table): void {
            $table->dropColumn(['is_international', 'transport_zone']);
        });
    }
};
