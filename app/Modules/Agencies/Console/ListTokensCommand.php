<?php

declare(strict_types=1);

namespace App\Modules\Agencies\Console;

use App\Modules\Agencies\Models\Agency;
use Illuminate\Console\Command;
use Laravel\Sanctum\PersonalAccessToken;

/** Lists an agency's tokens: name, abilities, last use. Never the token itself (only its hash is stored). */
final class ListTokensCommand extends Command
{
    protected $signature = 'agency:tokens {agency : Agency id}';

    protected $description = "List an agency's API tokens (names, abilities, last used)";

    public function handle(): int
    {
        $agency = Agency::query()->find($this->argument('agency'));
        if (! $agency instanceof Agency) {
            $this->components->error('No agency with that id.');

            return self::FAILURE;
        }

        $rows = $agency->tokens()->orderBy('created_at')->get()->map(fn (PersonalAccessToken $token): array => [
            $token->name,
            implode(', ', array_filter((array) $token->abilities, is_string(...))),
            $token->last_used_at?->toIso8601String() ?? 'never',
            $token->created_at?->toIso8601String() ?? '',
        ])->all();

        $this->table(['Name', 'Abilities', 'Last used', 'Created'], $rows);

        return self::SUCCESS;
    }
}
