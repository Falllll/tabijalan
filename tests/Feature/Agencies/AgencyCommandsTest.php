<?php

declare(strict_types=1);

use App\Modules\Agencies\Enums\Ability;
use App\Modules\Agencies\Enums\Locale;
use App\Modules\Agencies\Enums\Tier;
use App\Modules\Agencies\Models\Agency;
use App\Shared\Currency;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\PersonalAccessToken;

/** Runs an Artisan command for real and returns [exit code, output]. */
function runArtisan(string $command, array $parameters = []): array
{
    $exitCode = Artisan::call($command, $parameters);

    return [$exitCode, Artisan::output()];
}

describe('agency:create', function (): void {
    it('creates an agency with defaults and a default token with every ability', function (): void {
        [$exitCode, $output] = runArtisan('agency:create', ['name' => 'Sakura Tours']);

        expect($exitCode)->toBe(0)
            ->and($output)->toContain('will not be shown again');

        $agency = Agency::query()->sole();
        expect($agency->name)->toBe('Sakura Tours')
            ->and($agency->tier)->toBe(Tier::Free)
            ->and($agency->base_currency)->toBe(Currency::IDR)
            ->and($agency->markup_bps)->toBe(1500)
            ->and($agency->locale)->toBe(Locale::English);

        $token = PersonalAccessToken::query()->sole();
        expect($token->name)->toBe('default')
            ->and($token->abilities)->toBe(Ability::values())
            ->and($token->tokenable_type)->toBe('agency')
            ->and($token->tokenable_id)->toBe($agency->id);
    });

    it('prints a plain-text token that authenticates and is stored only as a hash', function (): void {
        [, $output] = runArtisan('agency:create', ['name' => 'Sakura Tours']);

        preg_match('/API token: (\S+)/', $output, $matches);
        $plain = $matches[1] ?? '';
        [, $secret] = explode('|', $plain, 2) + [1 => ''];

        $token = PersonalAccessToken::findToken($plain);
        expect($token)->not->toBeNull()
            ->and($token?->token)->toBe(hash('sha256', $secret))
            ->and($token?->token)->not->toBe($secret);
    });

    it('accepts every option', function (): void {
        [$exitCode] = runArtisan('agency:create', [
            'name' => 'Nusantara Trips',
            '--tier' => 'pro',
            '--currency' => 'USD',
            '--markup' => '0',
            '--locale' => 'id',
        ]);

        $agency = Agency::query()->sole();
        expect($exitCode)->toBe(0)
            ->and($agency->tier)->toBe(Tier::Pro)
            ->and($agency->base_currency)->toBe(Currency::USD)
            ->and($agency->markup_bps)->toBe(0)
            ->and($agency->locale)->toBe(Locale::Indonesian);
    });

    it('rejects bad input without creating anything', function (array $options, string $message): void {
        [$exitCode, $output] = runArtisan('agency:create', ['name' => 'Sakura Tours', ...$options]);

        expect($exitCode)->toBe(1)
            ->and($output)->toContain($message)
            ->and(Agency::query()->count())->toBe(0)
            ->and(PersonalAccessToken::query()->count())->toBe(0);
    })->with([
        'unknown tier' => [['--tier' => 'gold'], 'tier'],
        'unknown currency' => [['--currency' => 'EUR'], 'currency'],
        'markup too high' => [['--markup' => '10001'], 'markup'],
        'negative markup' => [['--markup' => '-5'], 'markup'],
        'decimal markup' => [['--markup' => '12.5'], 'markup'],
        'text markup' => [['--markup' => 'lots'], 'markup'],
        'unknown locale' => [['--locale' => 'jp'], 'locale'],
        'blank name' => [['name' => '   '], 'name'],
    ]);
});

describe('agency:token', function (): void {
    it('issues a token with only the requested abilities', function (): void {
        $agency = Agency::factory()->create();

        [$exitCode, $output] = runArtisan('agency:token', [
            'agency' => $agency->id,
            '--name' => 'back-office',
            '--ability' => ['plans:read', 'catalogue:read'],
        ]);

        expect($exitCode)->toBe(0)
            ->and($output)->toContain('will not be shown again');

        $token = $agency->tokens()->sole();
        expect($token->name)->toBe('back-office')
            ->and($token->abilities)->toBe(['plans:read', 'catalogue:read']);
    });

    it('rejects bad input without issuing a token', function (Closure $parameters, string $message): void {
        $agency = Agency::factory()->create();

        [$exitCode, $output] = runArtisan('agency:token', $parameters($agency));

        expect($exitCode)->toBe(1)
            ->and($output)->toContain($message)
            ->and(PersonalAccessToken::query()->count())->toBe(0);
    })->with([
        'unknown ability' => [fn (Agency $a) => ['agency' => $a->id, '--ability' => ['plans:read', 'plans:delete']], 'Unknown ability "plans:delete"'],
        'wildcard ability' => [fn (Agency $a) => ['agency' => $a->id, '--ability' => ['*']], 'Unknown ability "*"'],
        'no ability' => [fn (Agency $a) => ['agency' => $a->id], 'Give at least one --ability'],
        'unknown agency' => [fn (Agency $a) => ['agency' => '00000000-0000-4000-8000-000000000000', '--ability' => ['plans:read']], 'No agency with id'],
        'malformed agency id' => [fn (Agency $a) => ['agency' => 'not-a-uuid', '--ability' => ['plans:read']], 'agency'],
    ]);
});
