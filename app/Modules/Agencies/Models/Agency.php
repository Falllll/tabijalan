<?php

declare(strict_types=1);

namespace App\Modules\Agencies\Models;

use App\Modules\Agencies\Enums\Locale;
use App\Modules\Agencies\Enums\Tier;
use App\Shared\Currency;
use Carbon\CarbonImmutable;
use Database\Factories\AgencyFactory;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\PersonalAccessToken;
use LogicException;

/**
 * A tenant. Agencies sign in with Sanctum API tokens only: there is no password
 * and no "remember me", so those parts of the Authenticatable contract are inert.
 *
 * @property string $id
 * @property string $name
 * @property Tier $tier
 * @property Currency $base_currency
 * @property int $markup_bps
 * @property Locale $locale
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'tier', 'base_currency', 'markup_bps', 'locale'])]
#[UseFactory(AgencyFactory::class)]
final class Agency extends Model implements Authenticatable
{
    /** @use HasApiTokens<PersonalAccessToken> */
    use HasApiTokens;

    /** @use HasFactory<AgencyFactory> */
    use HasFactory;

    use HasUuids;

    public const int MAX_MARKUP_BPS = 10000;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tier' => Tier::class,
            'base_currency' => Currency::class,
            'markup_bps' => 'integer',
            'locale' => Locale::class,
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function getAuthIdentifierName(): string
    {
        return $this->getKeyName();
    }

    public function getAuthIdentifier(): string
    {
        return $this->id;
    }

    public function getAuthPasswordName(): string
    {
        return 'password';
    }

    public function getAuthPassword(): string
    {
        throw new LogicException('Agencies authenticate with API tokens, not passwords.');
    }

    public function getRememberToken(): ?string
    {
        return null;
    }

    public function setRememberToken($value): void
    {
        // Agencies have no "remember me" sessions.
    }

    public function getRememberTokenName(): string
    {
        return '';
    }
}
