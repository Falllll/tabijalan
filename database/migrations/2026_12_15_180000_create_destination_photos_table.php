<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One cached cover photo per destination. Only metadata and hotlink URLs: images stay on Unsplash's CDN.
        Schema::create('destination_photos', function (Blueprint $table): void {
            $table->foreignUuid('destination_id')->primary()->constrained('destinations')->cascadeOnDelete();
            $table->string('source', 16); // unsplash
            $table->string('external_id', 64);
            $table->string('url', 1024); // urls.regular (hotlinked)
            $table->string('thumb_url', 1024); // urls.small
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->string('color', 16)->nullable();
            $table->string('blur_hash', 64)->nullable();
            $table->string('alt', 512)->nullable();
            $table->string('photographer_name', 255);
            $table->string('photographer_url', 512); // profile, without utm (added when served)
            $table->string('photo_page_url', 512); // links.html
            $table->string('download_location', 1024); // tracked once, never served
            $table->timestamp('download_tracked_at')->nullable();
            $table->timestamp('fetched_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('destination_photos');
    }
};
