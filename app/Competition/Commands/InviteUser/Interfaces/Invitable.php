<?php

namespace App\Competition\Commands\InviteUser\Interfaces;

use App\Models\Competition\Competition;

interface Invitable
{
    public function inviteUser($user, Competition $competition, $loggedUser);
}
