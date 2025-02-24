<?php

namespace App\Competition\Traits;

use App\Models\Competition\Competition;
use App\Models\Options;

/**
 * Trait CompetitionStore.
 *
 * Encapsulates the logic required to store competition-related data. It includes
 * validation processes, storing actions, and helper methods to fetch and process
 * data from store requests.
 */

trait SiteOptions
{

    public function calcSiteCommission( $capacity, $SiteCommission)
    {
        return $capacity * $SiteCommission;
    }



}
