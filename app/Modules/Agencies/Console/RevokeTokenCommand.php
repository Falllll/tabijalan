<?php

declare(strict_types=1);

namespace App\Modules\Agencies\Console;

use App\Modules\Agencies\Models\Agency;
use Illuminate\Console\Command;

/** Revokes (deletes) every token of the agency with this name. */
final class RevokeTokenCommand extends Command
{
    protected $signature = 'agency:revoke-token {agency : Agency id} {tokenName : Token name, as agency:tokens lists it}';

    protected $description = 'Revoke an agency API token by name';

    public function handle(): int
    {
        $agency = Agency::query()->find($this->argument('agency'));
        if (! $agency instanceof Agency) {
            $this->components->error('No agency with that id.');

            return self::FAILURE;
        }

        $name = $this->argument('tokenName');
        $tokens = $agency->tokens()->where('name', $name);
        $deleted = $tokens->count();
        $tokens->delete();

        if ($deleted === 0) {
            $this->components->error('No token with that name.');

            return self::FAILURE;
        }

        $this->components->info("Revoked {$deleted} token(s) named \"{$name}\" for {$agency->name}.");

        return self::SUCCESS;
    }
}
