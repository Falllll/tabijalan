<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Console;

use App\Modules\Catalogue\Photos\PhotoRefresher;
use Illuminate\Console\Command;

final class RefreshPhotosCommand extends Command
{
    protected $signature = 'photos:refresh {--limit=20 : Most destinations to search in this run (1-45)} {--force : Also refresh photos younger than 30 days}';

    protected $description = 'Fetch destination cover photos from Unsplash (needs UNSPLASH_ACCESS_KEY; without it photos stay null)';

    public function handle(PhotoRefresher $refresher): int
    {
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT);
        if ($limit === false || $limit < 1 || $limit > 45) {
            $this->components->error('--limit must be a whole number from 1 to 45 (Unsplash demo keys allow 50 requests an hour).');

            return self::FAILURE;
        }

        $result = $refresher->refresh($limit, (bool) $this->option('force'));

        if (! $result['enabled']) {
            $this->components->warn('UNSPLASH_ACCESS_KEY is not set: nothing fetched, destination photos stay null.');

            return self::SUCCESS;
        }

        $this->components->info("Searched {$result['searched']}, stored {$result['stored']}, failed {$result['failed']}.");

        return $result['failed'] > 0 && $result['stored'] === 0 ? self::FAILURE : self::SUCCESS;
    }
}
