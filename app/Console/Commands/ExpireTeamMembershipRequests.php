<?php

namespace App\Console\Commands;

use App\Services\Team\TeamMembershipExpiry;
use Illuminate\Console\Command;

class ExpireTeamMembershipRequests extends Command
{
    protected $signature = 'teams:expire-membership-requests';

    protected $description = 'Expire overdue team membership requests, invitations and creation offers';

    public function handle(TeamMembershipExpiry $expiry): int
    {
        $counts = $expiry->run();
        $this->info(sprintf('Expired %d membership requests and %d creation offers.', $counts['requests'], $counts['offers']));

        $this->info(sprintf('Expired %d transfer challenges.', $expiry->expireTransfers()));

        $this->info(sprintf('Expired %d ownership transfer challenges.', $expiry->expireOwnershipTransfers()));

        if (app()->environment('testing')) {
            $this->info(sprintf('Processed %d membership lifecycle transitions.', app(\App\Services\Team\Finance\TeamMembershipLifecycle::class)->run()));
        }

        return self::SUCCESS;
    }
}
