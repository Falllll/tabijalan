<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Photos;

final readonly class PhotoResult
{
    public function __construct(
        public string $source,
        public string $externalId,
        public string $url,
        public string $thumbUrl,
        public int $width,
        public int $height,
        public ?string $color,
        public ?string $blurHash,
        public ?string $alt,
        public string $photographerName,
        public string $photographerUrl,
        public string $photoPageUrl,
        public string $downloadLocation,
    ) {}
}
