<?php

namespace App\Events\Competition;

use App\Models\Competition\Competition;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CompetitionSaved
{
    use Dispatchable;
    use SerializesModels;

    public $competition;
    public $user;


    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct(Competition $competition, User $user)
    {
        $this->competition = $competition;
        $this->user        = $user;
    }
}
