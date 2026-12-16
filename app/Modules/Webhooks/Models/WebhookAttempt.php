<?php

declare(strict_types=1);

namespace App\Modules\Webhooks\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $webhook_delivery_id
 * @property int $attempt
 * @property int|null $status
 * @property string|null $error
 * @property int $duration_ms
 * @property CarbonImmutable $attempted_at
 */
#[WithoutTimestamps]
final class WebhookAttempt extends Model
{
    /** @var list<string> */
    protected $guarded = ['*'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'attempt' => 'integer',
            'status' => 'integer',
            'duration_ms' => 'integer',
            'attempted_at' => 'immutable_datetime',
        ];
    }
}
