<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Models;

use App\Modules\Catalogue\Photos\Attribution;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Config;

/**
 * @property string $destination_id
 * @property string $source
 * @property string $external_id
 * @property string $url
 * @property string $thumb_url
 * @property int $width
 * @property int $height
 * @property string|null $color
 * @property string|null $blur_hash
 * @property string|null $alt
 * @property string $photographer_name
 * @property string $photographer_url
 * @property string $photo_page_url
 * @property string $download_location
 * @property CarbonImmutable|null $download_tracked_at
 * @property CarbonImmutable $fetched_at
 */
#[WithoutTimestamps]
final class DestinationPhoto extends Model
{
    protected $primaryKey = 'destination_id';

    protected $keyType = 'string';

    public $incrementing = false;

    /** @var list<string> */
    protected $guarded = ['*'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'download_tracked_at' => 'immutable_datetime',
            'fetched_at' => 'immutable_datetime',
        ];
    }

    /** @return array<string, mixed> the API's "photo" object, with the attribution Unsplash requires */
    public function toApi(): array
    {
        $app = Config::get('services.unsplash.app_name');
        $app = is_string($app) && $app !== '' ? $app : 'tabijalan';
        $photographer = Attribution::withUtm($this->photographer_url, $app);
        $unsplash = Attribution::withUtm('https://unsplash.com/', $app);

        return [
            'url' => $this->url,
            'thumbUrl' => $this->thumb_url,
            'width' => $this->width,
            'height' => $this->height,
            'color' => $this->color,
            'blurHash' => $this->blur_hash,
            'alt' => $this->alt,
            'source' => $this->source,
            'pageUrl' => Attribution::withUtm($this->photo_page_url, $app),
            'attribution' => [
                'text' => "Photo by {$this->photographer_name} on Unsplash",
                'photographerName' => $this->photographer_name,
                'photographerUrl' => $photographer,
                'sourceName' => 'Unsplash',
                'sourceUrl' => $unsplash,
                'html' => sprintf('Photo by <a href="%s">%s</a> on <a href="%s">Unsplash</a>',
                    e($photographer), e($this->photographer_name), e($unsplash)),
            ],
        ];
    }
}
