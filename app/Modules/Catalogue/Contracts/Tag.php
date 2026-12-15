<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Contracts;

/**
 * The interest vocabulary. Destination tags, attraction tags, the destinations filter
 * and plan interests are all validated against this list.
 */
enum Tag: string
{
    case Culture = 'culture';
    case Food = 'food';
    case Nature = 'nature';
    case Beach = 'beach';
    case Nightlife = 'nightlife';
    case Shopping = 'shopping';
    case History = 'history';
    case Adventure = 'adventure';
    case Family = 'family';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
