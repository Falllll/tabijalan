<?php

declare(strict_types=1);

namespace App\Shared;

/**
 * Comfort level used for hotel rates and daily costs (meals + local transport).
 * Shared because Catalogue stores daily costs per tier and Pricing quotes hotels per tier.
 */
enum PriceTier: string
{
    case Budget = 'budget';
    case Mid = 'mid';
    case Luxury = 'luxury';
}
