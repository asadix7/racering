<?php

namespace App\Services\Team;

use App\Models\Team;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Fail closed until authoritative competition and financial obligations
 * are integrated. A trusted domain implementation must lock and check both
 * sources in the same transaction; caller-provided flags are not evidence.
 */
class TeamDissolutionGuard
{
    public function assertClear(Team $team): void
    {
        if (DB::transactionLevel() === 0) {
            throw new \LogicException('Dissolution checks require a transaction.');
        }
        if (DB::table('team_roster_locks')->where('team_id', $team->id)->whereNull('released_at')->lockForUpdate()->first(['id'])) {
            throw ValidationException::withMessages(['team' => 'An official roster remains active.']);
        }
        throw ValidationException::withMessages(['team' => 'Competition and financial clearance is not integrated.']);
    }
}
