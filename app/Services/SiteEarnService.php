<?php

namespace App\Services;

use App\Models\Competition\Competition;
use App\Models\SiteEarn;
use App\Models\User;
use App\Models\WalletTransaction;
use Exception;
use Illuminate\Support\Collection;

class SiteEarnService
{
    public function __construct()
    {
    }

    public function  createNewLog($data){


        SiteEarn::creat();
    }

}
