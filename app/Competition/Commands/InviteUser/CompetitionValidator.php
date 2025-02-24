<?php

namespace App\Competition\Commands\InviteUser;

use App\Models\Competition\Competition;
use App\Models\User;
use Illuminate\Http\Request;
use Exception;

class CompetitionValidator
{
    protected Competition $competition;
    protected Request $request;
    private User $loggedUser;

    public function __construct($request, $loggedUser, $competition)
    {
        $this->competition = $competition;
        $this->request     = $request;
        $this->loggedUser  = $loggedUser;
    }


    public function validate()
    {
        if (!$this->competition->hasCapacity()) {
            throw new Exception('ظرفیت مسابقه تکمیل است');
        }

        if (!$this->competition->purchasable()) {
            throw new Exception('بازی شروع شده است');
        }

        $inviteeUsername = $this->request->get('invite_to');
        if ($inviteeUsername && $this->loggedUser->username === $inviteeUsername) {
            throw new Exception('شما نمی‌توانید خودتان را دعوت کنید');
        }


        return true;
    }
}
