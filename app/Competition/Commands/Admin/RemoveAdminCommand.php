<?php

namespace App\Competition\Commands\Admin;

use App\Competition\Interfaces\Command;
use App\Models\CompetitionAdmin;
use Exception;
use Illuminate\Http\Request;

class RemoveAdminCommand implements Command
{
    use AdminCommandHelpers;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function execute($competition)
    {
        $this->ensureAdminFeatureAvailable($competition);

        $admin = $this->findAdmin($competition, [CompetitionAdmin::STATUS_ACCEPTED]);
        if ($admin->user_id == auth()->id()) {
            throw new Exception('امکان حذف خودتان وجود ندارد');
        }

        $admin->update(['status' => CompetitionAdmin::STATUS_CANCELED]);

        return [
            'ok'  => true,
            'msg' => 'ادمین از مسابقه حذف شد',
        ];
    }
}
