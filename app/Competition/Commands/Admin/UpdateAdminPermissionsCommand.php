<?php

namespace App\Competition\Commands\Admin;

use App\Competition\Interfaces\Command;
use App\Models\CompetitionAdmin;
use Exception;
use Illuminate\Http\Request;

class UpdateAdminPermissionsCommand implements Command
{
    use AdminCommandHelpers;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function execute($competition)
    {
        $this->ensureAdminFeatureAvailable($competition);

        $admin = $this->findAdmin($competition, [CompetitionAdmin::STATUS_PENDING, CompetitionAdmin::STATUS_ACCEPTED]);
        if ($admin->user_id == auth()->id()) {
            throw new Exception('امکان تغییر دسترسی خودتان وجود ندارد');
        }

        $admin->update(['permissions' => $this->validatedPermissions()]);

        return [
            'ok'  => true,
            'msg' => 'دسترسی‌های ادمین بروزرسانی شد',
        ];
    }
}
