<?php

declare(strict_types=1);

namespace App\Modules\Agencies\Enums;

enum Tier: string
{
    case Free = 'free';
    case Pro = 'pro';
}
