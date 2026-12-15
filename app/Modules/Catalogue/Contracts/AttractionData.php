<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Contracts;

final readonly class AttractionData
{
    /** @param  list<Tag>  $tags */
    public function __construct(
        public string $id,
        public string $name,
        public array $tags,
        public bool $isIndoor,
        public int $durationMinutes,
        /** per person, in the region currency */
        public int $ticketMinor,
    ) {}
}
