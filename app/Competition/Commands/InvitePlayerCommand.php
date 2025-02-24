<?php

namespace App\Competition\Commands;

use App\Competition\Commands\InviteUser\CompetitionValidator;
use App\Competition\Commands\InviteUser\InviteRegisteredUserStrategy;
use App\Competition\Commands\InviteUser\InviteRequestValidator;
use App\Competition\Commands\InviteUser\InviteUnregisteredUserStrategy;
use App\Competition\Interfaces\Command;
use App\Models\User;
use App\Rules\CheckBanUser;
use App\Services\OTPService;
use Exception;
use Illuminate\Http\Request;

class InvitePlayerCommand implements Command
{
    protected $OTPService;
    protected $request;
    protected $competition;
    protected $loggedUser;


    public function __construct(OTPService $OTPService, Request $request)
    {
        $this->OTPService = $OTPService;
        $this->request    = $request;
    }

    protected function getStrategy()
    {
        switch ($this->request->get('type')) {
            case "registered":
                return new InviteRegisteredUserStrategy($this->competition, $this->loggedUser);
            case "unregistered":
                return new InviteUnregisteredUserStrategy($this->OTPService, $this->request, $this->competition, $this->loggedUser);
            default:
                return null;
        }
    }

    public function execute($competition)
    {
        $this->competition = $competition;
        $this->setLoggedUser();

        $user = $this->getUserFromRequest();


        $this->validation($user);

        $strategy = $this->getStrategy();

        if ($strategy === null) {
            return ['ok' => false, 'msg' => "نوع دعوت نامعتبر است"];
        }


        return $strategy->invite($user);
    }

    private function getUserFromRequest()
    {
        switch ($this->request->get('type')) {
            case "registered":
                return User::firstWhere(['username' => $this->request->get('invite_to')]);
            case "unregistered":
                return   User::where('phone', $this->request->get('phone'))->first();
        }
    }

    private function setLoggedUser()
    {
        $this->loggedUser = auth()->user();
    }

    private function validation($invitedUser)
    {
        (new InviteRequestValidator($this->request, $this->loggedUser))->validate();

        //Check Capacity for Invite
        (new CompetitionValidator($this->request, $this->loggedUser, $this->competition))->validate();



        // بررسی محدودیت‌های مسابقه
        $restrictionsChecker = new CheckBanUser($this->competition);
        if (!$restrictionsChecker->passes('attribute', $invitedUser)) {
            throw new Exception($restrictionsChecker->message());
        }
    }
}
