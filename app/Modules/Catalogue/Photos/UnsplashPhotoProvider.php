<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Photos;

use App\Shared\JsonFields;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Unsplash API (https://unsplash.com/documentation), public Client-ID access.
 * Without UNSPLASH_ACCESS_KEY it is disabled and never touches the network.
 *  - search: GET /search/photos?query=&per_page=1&orientation=landscape&content_filter=high
 *  - images are hotlinked from urls.* (never downloaded or rehosted);
 *  - "download" tracking: GET links.download_location with the key, once, when a photo is put to use.
 */
final readonly class UnsplashPhotoProvider implements PhotoProvider
{
    public function __construct(
        private ?string $accessKey,
        private string $baseUrl,
        private string $userAgent,
        private ?string $caBundle = null,
    ) {}

    public function isEnabled(): bool
    {
        return $this->accessKey !== null && $this->accessKey !== '';
    }

    public function search(string $query): ?PhotoResult
    {
        if (! $this->isEnabled()) {
            return null;
        }

        try {
            $json = $this->client()->get(rtrim($this->baseUrl, '/').'/search/photos', [
                'query' => $query,
                'per_page' => 1,
                'orientation' => 'landscape',
                'content_filter' => 'high',
            ])->throw()->json();
        } catch (ConnectionException|RequestException $exception) {
            throw new PhotosUnavailable('Unsplash search failed: '.$exception->getMessage(), 0, $exception);
        }

        $first = JsonFields::list($json, 'results')[0] ?? null;
        if (! is_array($first)) {
            return null;
        }

        $id = JsonFields::string($first, 'id');
        $url = JsonFields::string($first, 'urls.regular');
        $thumb = JsonFields::string($first, 'urls.small');
        $name = JsonFields::string($first, 'user.name');
        $profile = JsonFields::string($first, 'user.links.html');
        $page = JsonFields::string($first, 'links.html');
        $download = JsonFields::string($first, 'links.download_location');

        if ($id === null || $url === null || $thumb === null || $name === null || $profile === null || $page === null || $download === null) {
            return null;
        }

        return new PhotoResult(
            source: 'unsplash',
            externalId: $id,
            url: $url,
            thumbUrl: $thumb,
            width: JsonFields::int($first, 'width') ?? 0,
            height: JsonFields::int($first, 'height') ?? 0,
            color: JsonFields::string($first, 'color'),
            blurHash: JsonFields::string($first, 'blur_hash'),
            alt: JsonFields::string($first, 'alt_description') ?? JsonFields::string($first, 'description'),
            photographerName: $name,
            photographerUrl: $profile,
            photoPageUrl: $page,
            downloadLocation: $download,
        );
    }

    public function trackDownload(string $downloadLocation): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        try {
            $this->client()->get($downloadLocation)->throw();
        } catch (ConnectionException|RequestException $exception) {
            throw new PhotosUnavailable('Unsplash download tracking failed: '.$exception->getMessage(), 0, $exception);
        }
    }

    private function client(): PendingRequest
    {
        $request = Http::withUserAgent($this->userAgent)
            ->acceptJson()
            ->withHeaders(['Accept-Version' => 'v1', 'Authorization' => 'Client-ID '.$this->accessKey])
            ->connectTimeout(5)
            ->timeout(15);

        return $this->caBundle !== null && $this->caBundle !== '' ? $request->withOptions(['verify' => $this->caBundle]) : $request;
    }
}
