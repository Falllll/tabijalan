<?php

declare(strict_types=1);

namespace App\Modules\Agencies\Console;

use App\Modules\Agencies\Enums\Ability;
use App\Modules\Agencies\Enums\Locale;
use App\Modules\Agencies\Enums\Tier;
use App\Modules\Agencies\Models\Agency;
use App\Shared\Currency;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Onboards an agency and prints its first API token. The plain-text token is shown
 * exactly once: only its SHA-256 hash is stored.
 */
final class CreateAgencyCommand extends Command
{
    protected $signature = 'agency:create
        {name : Agency display name}
        {--tier=free : free or pro}
        {--currency=IDR : Base currency (IDR, JPY or USD)}
        {--markup=1500 : Markup in basis points, 0-10000 (1500 = 15.00%)}
        {--locale=en : Default text locale (en or id)}';

    protected $description = 'Create a travel agency and issue its first API token with every ability';

    public function handle(): int
    {
        $input = [
            'name' => $this->argument('name'),
            'tier' => $this->option('tier'),
            'currency' => $this->option('currency'),
            'markup' => $this->option('markup'),
            'locale' => $this->option('locale'),
        ];

        $validator = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'tier' => ['required', 'string', Rule::enum(Tier::class)],
            'currency' => ['required', 'string', Rule::enum(Currency::class)],
            'markup' => ['required', 'string', 'regex:/\A\d{1,5}\z/', 'integer', 'between:0,'.Agency::MAX_MARKUP_BPS],
            'locale' => ['required', 'string', Rule::enum(Locale::class)],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        /** @var array{name: string, tier: string, currency: string, markup: string, locale: string} $valid */
        $valid = $validator->validated();

        [$agency, $plainTextToken] = DB::transaction(function () use ($valid): array {
            $agency = Agency::query()->create([
                'name' => trim($valid['name']),
                'tier' => Tier::from($valid['tier']),
                'base_currency' => Currency::from($valid['currency']),
                'markup_bps' => (int) $valid['markup'],
                'locale' => Locale::from($valid['locale']),
            ]);

            return [$agency, $agency->createToken('default', Ability::values())->plainTextToken];
        });

        $this->components->info("Agency \"{$agency->name}\" created.");
        $this->components->twoColumnDetail('Agency id', $agency->id);
        $this->components->twoColumnDetail('Abilities', implode(', ', Ability::values()));
        $this->newLine();
        $this->line('API token: '.$plainTextToken);
        $this->components->warn('Copy this token now. It will not be shown again.');

        return self::SUCCESS;
    }
}
