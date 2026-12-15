<?php

declare(strict_types=1);

namespace App\Modules\Planning\Planner;

use App\Modules\Planning\Enums\ItemKind;
use App\Shared\Money;

final readonly class DraftItem
{
    public function __construct(
        public ItemKind $kind,
        public string $title,
        /** in the plan currency */
        public Money $cost,
        public ?string $attractionId = null,
        public string $priceSource = 'simulated',
    ) {}
}
