<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $code IATA code
 * @property string $name
 * @property string $region_id
 * @property float $latitude
 * @property float $longitude
 * @property bool $is_international scheduled international passenger flights
 * @property string|null $transport_zone ground-connected area; another zone needs a domestic flight
 * @property-read Region $region
 */
#[Fillable(['code', 'name', 'region_id', 'latitude', 'longitude', 'is_international', 'transport_zone'])]
final class Airport extends Model
{
    use HasUuids;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float', 'is_international' => 'boolean'];
    }

    /** @return BelongsTo<Region, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }
}
