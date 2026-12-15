<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts;

use App\Shared\Money;

final readonly class PriceQuote
{
    public const string SOURCE_SIMULATED = 'simulated';

    public function __construct(
        /** e.g. flight:CGK-HND, transport:tokyo-kyoto, hotel:kyoto:mid */
        public string $routeKey,
        public Money $price,
        public string $source = self::SOURCE_SIMULATED,
    ) {}
}
