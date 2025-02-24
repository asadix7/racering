<?php

namespace App\Competition\Traits;

use App\Models\Competition\Competition;
use App\Models\User;

/**
 * Trait CompetitionStore.
 *
 * Encapsulates the logic required to store competition-related data. It includes
 * validation processes, storing actions, and helper methods to fetch and process
 * data from store requests.
 */

trait CompetitionStore
{
    use SiteOptions;

    protected function postStoreActions(Competition $competition, array $data, User $user)
    {
    }

    public function fetchAwardsFromRequest(array $data)
    {
        return $this->dependencies->getAwardsManager()->fetchAwardsFromRequest($data);
    }

    public function getOldFreezePrizeForAwards(User $creator, Competition $competition)
    {
        return $this->dependencies->getAwardsManager()->fetchOldFreezePrizeForAwards($creator, $competition );
    }

    public function fetchStoreRequestTotalAwards($awards)
    {
        $totalAwardsPrice = $this->dependencies->getAwardsManager()->calcTotalAwardsPriceFromRequest($awards);
        return  $totalAwardsPrice;
    }


    public function fetchRetryChancesRequest(array $data)
    {
        if (isset($data['hasRetryChances']) && isset($data["retryChances"])) {
            return collect((bool)$data['hasRetryChances'] ? $data['retryChances'] : [])->reject(function ($chance) {
                return is_null($chance);
            });
        }
    }
}
