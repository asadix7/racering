<?php

namespace App\Services;

use App\Models\Competition\Competition;
use Illuminate\Support\Collection;

class RetryChancesManager
{
    public function addRetryChancesToCompetition(Competition $competition, Collection $retryChances)
    {
        if (!empty($retryChances) && $retryChances->count() > 0) {
            $competition->meta()->updateOrCreate(['key' => 'retryChances'], ['value' => $retryChances->toJson()]);
        }
    }
}
