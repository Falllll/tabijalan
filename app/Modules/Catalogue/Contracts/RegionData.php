<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Contracts;

use App\Shared\Currency;

final readonly class RegionData
{
    public function __construct(
        public string $id,
        public string $code,
        public string $name,
        public Currency $currency,
    ) {}
}
