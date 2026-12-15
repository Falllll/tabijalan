<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property CarbonImmutable $date
 * @property string $base
 * @property string $quote
 * @property string $rate decimal string, never a float
 * @property string $source
 */
#[Fillable(['date', 'base', 'quote', 'rate', 'source'])]
final class FxRate extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['date' => 'immutable_date', 'rate' => 'decimal:10'];
    }
}
