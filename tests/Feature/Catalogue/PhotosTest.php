<?php

declare(strict_types=1);

use App\Modules\Catalogue\Jobs\TrackPhotoDownload;
use App\Modules\Catalogue\Models\DestinationPhoto;
use App\Modules\Catalogue\Photos\PhotoProvider;
use App\Modules\Catalogue\Photos\PhotoRefresher;
use Database\Seeders\CatalogueSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

/**
 * No real response could be recorded: that needs an Unsplash key, and the project uses none.
 * The fixture follows the documented search response (unsplash.com/documentation#search-photos),
 * plus links.download_location as documented for photo objects.
 */
function unsplashFixture(): array
{
    return json_decode((string) file_get_contents(base_path('tests/Fixtures/unsplash/search-photos-documented-shape.json')), true, flags: JSON_THROW_ON_ERROR);
}

function withUnsplashKey(): void
{
    Config::set('services.unsplash.access_key', 'test-access-key');
    app()->forgetInstance(PhotoProvider::class);
}

beforeEach(function (): void {
    Http::preventStrayRequests();
    $this->seed(CatalogueSeeder::class);
});

it('keeps photo null and calls nothing without UNSPLASH_ACCESS_KEY', function (): void {
    Config::set('services.unsplash.access_key', null);
    app()->forgetInstance(PhotoProvider::class);
    Http::fake();

    expect(app(PhotoRefresher::class)->refresh())->toBe(['enabled' => false, 'searched' => 0, 'stored' => 0, 'failed' => 0]);
    $this->artisan('photos:refresh')->expectsOutputToContain('UNSPLASH_ACCESS_KEY is not set')->assertSuccessful();
    $this->getJson('/v1/destinations/kyoto', bearer(issueToken()))->assertOk()->assertJsonPath('data.photo', null);

    Http::assertNothingSent();
});

it('searches Unsplash with the Client-ID, caches the photo and queues the download tracking once', function (): void {
    withUnsplashKey();
    Queue::fake();
    Http::fake(['api.unsplash.com/search/photos*' => Http::response(unsplashFixture())]);

    expect(app(PhotoRefresher::class)->refresh(3))->toBe(['enabled' => true, 'searched' => 3, 'stored' => 3, 'failed' => 0]);

    Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://api.unsplash.com/search/photos?')
        && $request['orientation'] === 'landscape'
        && $request['per_page'] === 1
        && $request->hasHeader('Authorization', 'Client-ID test-access-key')
        && $request->hasHeader('Accept-Version', 'v1'));
    Queue::assertPushed(TrackPhotoDownload::class, 3);

    // Fresh photos are not searched again; --force does.
    expect(app(PhotoRefresher::class)->refresh(3)['searched'])->toBe(3); // the next three destinations
    expect(DestinationPhoto::query()->count())->toBe(6);
    Queue::assertPushed(TrackPhotoDownload::class, 6);
    app(PhotoRefresher::class)->refresh(3, force: true);
    Queue::assertPushed(TrackPhotoDownload::class, 6); // same photo ids: tracked already queued, no new tracking
});

it('serves the hotlinked photo with Unsplash attribution and utm links', function (): void {
    withUnsplashKey();
    Queue::fake();
    Http::fake(['api.unsplash.com/search/photos*' => Http::response(unsplashFixture())]);
    app(PhotoRefresher::class)->refresh(20);

    $photo = $this->getJson('/v1/destinations/kyoto', bearer(issueToken()))->assertOk()->json('data.photo');

    expect($photo)->toMatchArray([
        'url' => 'https://images.unsplash.com/photo-1416339306562-f3d12fefd36f?ixid=TEST&q=75&fm=jpg&w=1080&fit=max',
        'width' => 4000,
        'height' => 3000,
        'alt' => 'torii gates along a path in kyoto',
        'source' => 'unsplash',
        'pageUrl' => 'http://unsplash.com/photos/eOLpJytrbsQ?utm_source=tabijalan&utm_medium=referral',
    ])->and($photo['attribution'])->toMatchArray([
        'text' => 'Photo by Jeff Sheldon on Unsplash',
        'photographerUrl' => 'http://unsplash.com/@ugmonk?utm_source=tabijalan&utm_medium=referral',
        'sourceUrl' => 'https://unsplash.com/?utm_source=tabijalan&utm_medium=referral',
    ])->and($photo['attribution']['html'])->toContain('href="http://unsplash.com/@ugmonk?utm_source=tabijalan&amp;utm_medium=referral"')
        ->and($photo)->not->toHaveKey('downloadLocation');
});

it('triggers download_location with the key, once', function (): void {
    withUnsplashKey();
    Queue::fake();
    Http::fake([
        'api.unsplash.com/search/photos*' => Http::response(unsplashFixture()),
        'api.unsplash.com/photos/*/download*' => Http::response(['url' => 'https://image.unsplash.com/example']),
    ]);
    app(PhotoRefresher::class)->refresh(1);
    $photo = DestinationPhoto::query()->sole();

    (new TrackPhotoDownload($photo->destination_id))->handle(app(PhotoProvider::class));
    (new TrackPhotoDownload($photo->destination_id))->handle(app(PhotoProvider::class));

    Http::assertSentCount(2); // one search + one tracking call
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.unsplash.com/photos/eOLpJytrbsQ/download?ixid=TEST'
        && $request->hasHeader('Authorization', 'Client-ID test-access-key'));
    expect($photo->refresh()->download_tracked_at)->not->toBeNull();
});

it('counts failures and keeps going when Unsplash is down or rate limited', function (): void {
    withUnsplashKey();
    Http::fake(['api.unsplash.com/*' => Http::response(['errors' => ['Rate Limit Exceeded']], 403)]);

    expect(app(PhotoRefresher::class)->refresh(2))->toBe(['enabled' => true, 'searched' => 2, 'stored' => 0, 'failed' => 2]);
    $this->artisan('photos:refresh', ['--limit' => 1])->assertFailed();
    $this->artisan('photos:refresh', ['--limit' => 99])->assertFailed();
    $this->getJson('/v1/destinations/kyoto', bearer(issueToken()))->assertOk()->assertJsonPath('data.photo', null);
});

it('stores nothing when the search has no results', function (): void {
    withUnsplashKey();
    Http::fake(['api.unsplash.com/*' => Http::response(['total' => 0, 'total_pages' => 0, 'results' => []])]);

    expect(app(PhotoRefresher::class)->refresh(2))->toMatchArray(['searched' => 2, 'stored' => 0, 'failed' => 0])
        ->and(DestinationPhoto::query()->count())->toBe(0);
});
