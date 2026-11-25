<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Validation\Validator;

/**
 * Same rules as StoreCompetitionRequest, except an insufficient wallet is not an error:
 * the controller turns the shortfall into a gateway payment instead.
 */
class PrepayCompetitionRequest extends StoreCompetitionRequest
{
    protected function validateBalanceWalletForCreateCompetition(User $user, $balanceMustHave, $validator)
    {
        // the shortfall is paid through the gateway before the competition is created
    }
}
