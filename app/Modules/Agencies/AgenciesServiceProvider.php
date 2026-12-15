<?php

declare(strict_types=1);

namespace App\Modules\Agencies;

use App\Modules\Agencies\Console\CreateAgencyCommand;
use App\Modules\Agencies\Console\IssueTokenCommand;
use App\Modules\Agencies\Models\Agency;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

final class AgenciesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Polymorphic columns (personal_access_tokens.tokenable_type) store "agency",
        // never a PHP class name, so classes can move without a data migration.
        Relation::enforceMorphMap(['agency' => Agency::class]);

        if ($this->app->runningInConsole()) {
            $this->commands([
                CreateAgencyCommand::class,
                IssueTokenCommand::class,
            ]);
        }
    }
}
