<?php

declare(strict_types=1);

namespace App\Modules\Planning\Enums;

enum ItemKind: string
{
    case Flight = 'flight';
    case Transport = 'transport';
    case Hotel = 'hotel';
    case Attraction = 'attraction';
    case Meal = 'meal';
    case FreeTime = 'free_time';
}
