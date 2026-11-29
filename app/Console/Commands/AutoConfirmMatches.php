<?php

namespace App\Console\Commands;

use App\Services\Match\MatchDeadlineService;
use Illuminate\Console\Command;

class AutoConfirmMatches extends Command
{
    protected $signature = 'matches:auto-confirm {--dry-run : Only list what would be confirmed}';

    protected $description = 'Confirm unanswered match times and results whose stage deadline has been reached';

    public function handle(MatchDeadlineService $service): int
    {
        $lines = $service->run((bool) $this->option('dry-run'));

        foreach ($lines as $line) {
            $this->line($line);
        }
        $this->info(count($lines) . ($this->option('dry-run') ? ' item(s) would be confirmed' : ' item(s) confirmed'));

        return self::SUCCESS;
    }
}
