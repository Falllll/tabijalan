<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Demo FX rates: 1 unit of `base` = `rate` units of `quote` (major units).
        Schema::create('fx_rates', function (Blueprint $table): void {
            $table->id();
            $table->date('date');
            $table->char('base', 3);
            $table->char('quote', 3);
            $table->decimal('rate', 20, 10);
            $table->string('source', 32)->default('demo');
            $table->timestamps();

            $table->unique(['date', 'base', 'quote']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fx_rates');
    }
};
