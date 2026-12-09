<?php

namespace App\Competition\Commands\InviteUser;

use App\Competition\Commands\InviteUser\Interfaces\Invitable;
use App\Competition\Commands\InviteUser\Interfaces\InviteStrategy;
use App\Competition\Commands\InviteUser\Traits\UserInviter;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class InviteRegisteredUserStrategy implements InviteStrategy, Invitable
{
    use UserInviter;

    protected $competition;
    protected $loggedUser;


    public function __construct($competition, $loggedUser)
    {
        $this->competition = $competition;
        $this->loggedUser  = $loggedUser;
    }

    public function invite($existingUser)
    {

        try {
            return   $this->inviteUser($existingUser, $this->competition, $this->loggedUser);

        } catch (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $e) {
            Log::error('خطا در ارسال ایمیل', [
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => true,
                'msg' => 'دعوت انجام شد، اما ارسال ایمیل با خطا مواجه شد.',
            ];

        } catch (\Exception $e) {
            return [
                'ok'  => false,
                'msg' => 'خطا در ثبت درخواست ',
            ];
        }
    }
}
