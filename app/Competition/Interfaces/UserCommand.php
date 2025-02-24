<?php

namespace App\Competition\Interfaces;

interface UserCommand
{
    public function execute($user, $competition);
}
