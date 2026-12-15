<?php

declare(strict_types=1);

namespace App\Modules\Agencies\Console;

use App\Modules\Agencies\Enums\Ability;
use App\Modules\Agencies\Models\Agency;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Issues an extra token for an existing agency with only the abilities asked for.
 */
final class IssueTokenCommand extends Command
{
    protected $signature = 'agency:token
        {agency : Agency id}
        {--name=extra : Token name, for the agency to recognise it}
        {--ability=* : Ability to grant (repeatable), e.g. --ability=plans:read}';

    protected $description = 'Issue an extra API token for an agency';

    public function handle(): int
    {
        $input = [
            'agency' => $this->argument('agency'),
            'name' => $this->option('name'),
            'abilities' => $this->option('ability'),
        ];

        $validator = Validator::make($input, [
            'agency' => ['required', 'string', 'uuid'],
            'name' => ['required', 'string', 'max:255'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => ['required', 'string', 'distinct', Rule::enum(Ability::class)],
        ], [
            'abilities.required' => 'Give at least one --ability. Valid abilities: '.implode(', ', Ability::values()).'.',
            'abilities.*.enum' => 'Unknown ability ":input". Valid abilities: '.implode(', ', Ability::values()).'.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        /** @var array{agency: string, name: string, abilities: list<string>} $valid */
        $valid = $validator->validated();

        $agency = Agency::query()->find($valid['agency']);

        if (! $agency instanceof Agency) {
            $this->components->error("No agency with id {$valid['agency']}.");

            return self::FAILURE;
        }

        $token = $agency->createToken($valid['name'], $valid['abilities']);

        $this->components->info("Token \"{$valid['name']}\" issued for {$agency->name}.");
        $this->components->twoColumnDetail('Abilities', implode(', ', $valid['abilities']));
        $this->newLine();
        $this->line('API token: '.$token->plainTextToken);
        $this->components->warn('Copy this token now. It will not be shown again.');

        return self::SUCCESS;
    }
}
