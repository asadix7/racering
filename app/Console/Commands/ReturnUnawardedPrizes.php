<?php

namespace App\Console\Commands;

use App\Enums\CompetitionStatus;
use App\Enums\FrozenAssetTypes;
use App\Models\Competition\Competition;
use Illuminate\Console\Command;

class ReturnUnawardedPrizes extends Command
{
    protected $signature = 'competitions:return-unawarded-prizes
                            {competition? : Limit to one competition id}
                            {--apply : Pay the organizers; without it the amounts are only listed}';

    protected $description = 'Return to organizers the prizes of finished competitions that had no winner';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $total = 0;

        Competition::query()
            ->where('status', CompetitionStatus::FINISHED)
            ->whereNotNull('end_at')
            ->when($this->argument('competition'), fn ($query, $id) => $query->whereKey($id))
            ->whereHas('allFrozenAssets', fn ($query) => $query
                ->where('type', FrozenAssetTypes::AS_AWARD)
                ->where('status', 1))
            ->chunkById(100, function ($competitions) use ($apply, &$total) {
                foreach ($competitions as $competition) {
                    $amount = $competition->returnUnawardedPrizes($apply);

                    if ($amount > 0) {
                        $total += $amount;
                        $this->line("competition {$competition->id} | organizer {$competition->user_id} | {$amount}");
                    }
                }
            });

        $this->info(($apply ? 'returned: ' : 'to be returned (dry run): ') . $total);

        return 0;
    }
}
