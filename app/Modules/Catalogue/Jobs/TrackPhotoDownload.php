<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Jobs;

use App\Modules\Catalogue\Models\DestinationPhoto;
use App\Modules\Catalogue\Photos\PhotoProvider;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Calls Unsplash's download_location once for a newly chosen cover photo (asynchronously, as the guidelines ask). */
final class TrackPhotoDownload implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 600];

    public function __construct(public readonly string $destinationId) {}

    public function handle(PhotoProvider $photos): void
    {
        $photo = DestinationPhoto::query()->find($this->destinationId);
        if ($photo === null || $photo->download_tracked_at !== null || ! $photos->isEnabled()) {
            return;
        }

        $photos->trackDownload($photo->download_location);
        $photo->forceFill(['download_tracked_at' => CarbonImmutable::now()])->save();
    }
}
