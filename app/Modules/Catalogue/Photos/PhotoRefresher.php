<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Photos;

use App\Modules\Catalogue\Jobs\TrackPhotoDownload;
use App\Modules\Catalogue\Models\Destination;
use App\Modules\Catalogue\Models\DestinationPhoto;
use Carbon\CarbonImmutable;

/**
 * Fills the destination_photos cache: destinations without a photo, or with one older than 30 days.
 * At most $limit searches per run (Unsplash demo keys allow 50 requests an hour; tracking calls count too).
 */
final readonly class PhotoRefresher
{
    public const int MAX_AGE_DAYS = 30;

    public function __construct(private PhotoProvider $photos) {}

    /** @return array{enabled: bool, searched: int, stored: int, failed: int} */
    public function refresh(int $limit = 20, bool $force = false): array
    {
        if (! $this->photos->isEnabled()) {
            return ['enabled' => false, 'searched' => 0, 'stored' => 0, 'failed' => 0];
        }

        $cutoff = CarbonImmutable::now()->subDays(self::MAX_AGE_DAYS);
        $destinations = Destination::query()
            ->with('region')
            ->when(! $force, fn ($query) => $query->whereDoesntHave('photo', fn ($photo) => $photo->where('fetched_at', '>=', $cutoff)))
            ->orderBy('slug')
            ->limit($limit)
            ->get();

        $searched = $stored = $failed = 0;
        foreach ($destinations as $destination) {
            $searched++;
            try {
                $result = $this->photos->search("{$destination->name} {$destination->region->name}");
            } catch (PhotosUnavailable) {
                $failed++;

                continue;
            }

            if ($result === null) {
                continue;
            }

            $photo = DestinationPhoto::query()->find($destination->id) ?? new DestinationPhoto;
            $changed = $photo->external_id !== $result->externalId;
            $photo->forceFill([
                'destination_id' => $destination->id,
                'source' => $result->source,
                'external_id' => $result->externalId,
                'url' => $result->url,
                'thumb_url' => $result->thumbUrl,
                'width' => $result->width,
                'height' => $result->height,
                'color' => $result->color,
                'blur_hash' => $result->blurHash,
                'alt' => $result->alt === null ? null : mb_substr($result->alt, 0, 500),
                'photographer_name' => $result->photographerName,
                'photographer_url' => $result->photographerUrl,
                'photo_page_url' => $result->photoPageUrl,
                'download_location' => $result->downloadLocation,
                'download_tracked_at' => $changed ? null : $photo->download_tracked_at,
                'fetched_at' => CarbonImmutable::now(),
            ])->save();
            $stored++;

            if ($changed) {
                TrackPhotoDownload::dispatch($destination->id);
            }
        }

        return ['enabled' => true, 'searched' => $searched, 'stored' => $stored, 'failed' => $failed];
    }
}
