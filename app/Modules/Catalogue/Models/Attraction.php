<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $destination_id
 * @property string $name
 * @property list<string> $tags values of Tag
 * @property bool $is_indoor
 * @property int $duration_minutes
 * @property int $ticket_minor per person, region currency, 0 if free
 * @property string $photo_query
 * @property-read Destination $destination
 */
#[Fillable(['destination_id', 'name', 'tags', 'is_indoor', 'duration_minutes', 'ticket_minor', 'photo_query'])]
final class Attraction extends Model
{
    use HasUuids;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'is_indoor' => 'boolean',
            'duration_minutes' => 'integer',
            'ticket_minor' => 'integer',
        ];
    }

    /** @return BelongsTo<Destination, $this> */
    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }
}
