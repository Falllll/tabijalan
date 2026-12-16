<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Photos;

interface PhotoProvider
{
    /** False when the provider can't be used (no access key): callers then keep photo null. */
    public function isEnabled(): bool;

    /** Best landscape photo for the search terms, or null when there is none. @throws PhotosUnavailable */
    public function search(string $query): ?PhotoResult;

    /** Tells the provider the photo was put to use (Unsplash "download" tracking). @throws PhotosUnavailable */
    public function trackDownload(string $downloadLocation): void;
}
