<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Models;

use App\Shared\Currency;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $code
 * @property string $name
 * @property Currency $currency
 */
#[Fillable(['code', 'name', 'currency'])]
final class Region extends Model
{
    use HasUuids;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['currency' => Currency::class];
    }

    /** @return HasMany<Destination, $this> */
    public function destinations(): HasMany
    {
        return $this->hasMany(Destination::class);
    }

    /** @return HasMany<Airport, $this> */
    public function airports(): HasMany
    {
        return $this->hasMany(Airport::class);
    }
}
