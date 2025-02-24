<?php

namespace App\Competition\Traits;

use App\Models\Competition\Competition;
use App\Models\User;

/**
 * Trait CompetitionUpdate.
 *
 * Provides methods for handling the update process of a competition. This includes
 * the validation and post-update actions that are applied to a Competition object.
 */
trait CompetitionUpdate
{
    protected function postUpdateActions(Competition $competition, array $data, User $user)
    {
    }
    public function addRulesTextToCompetition(Competition $competition, array $data)
    {
        $rules        = $competition->meta()->firstOrNew(['key' => 'rules']);
        $rules->value = $data['rules'];
        $rules->save();
    }
}
