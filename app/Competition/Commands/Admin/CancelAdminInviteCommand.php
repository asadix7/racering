<?php

namespace App\Competition\Commands\Admin;

use App\Competition\Interfaces\Command;
use App\Models\CompetitionAdmin;
use Illuminate\Http\Request;

class CancelAdminInviteCommand implements Command
{
    use AdminCommandHelpers;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function execute($competition)
    {
        $this->ensureAdminFeatureAvailable($competition);

        $admin = $this->findAdmin($competition, [CompetitionAdmin::STATUS_PENDING]);
        $admin->update(['status' => CompetitionAdmin::STATUS_CANCELED]);

        return [
            'ok'  => true,
            'msg' => 'دعوتنامه ادمین لغو شد',
        ];
    }
}
