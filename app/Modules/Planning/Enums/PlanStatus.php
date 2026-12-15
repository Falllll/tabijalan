<?php

declare(strict_types=1);

namespace App\Modules\Planning\Enums;

enum PlanStatus: string
{
    case Quoted = 'quoted';
    case Saved = 'saved';
    case Archived = 'archived';
}
