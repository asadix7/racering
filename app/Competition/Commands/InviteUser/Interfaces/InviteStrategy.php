<?php

namespace App\Competition\Commands\InviteUser\Interfaces;

interface InviteStrategy
{
    public function invite($user);
}
