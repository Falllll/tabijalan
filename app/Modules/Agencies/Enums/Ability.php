<?php

declare(strict_types=1);

namespace App\Modules\Agencies\Enums;

/**
 * Token abilities. Routes check them with the "abilities:" middleware.
 */
enum Ability: string
{
    case CatalogueRead = 'catalogue:read';
    case PlansRead = 'plans:read';
    case PlansWrite = 'plans:write';
    case UsageRead = 'usage:read';
    case WebhooksManage = 'webhooks:manage';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
