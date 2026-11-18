<?php

namespace App\Competition\Commands\Admin;

use App\Enums\CompetitionAdminPermission;
use App\Competition\Interfaces\Command;
use App\Models\Competition\Competition;
use App\Models\CompetitionAdmin;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InviteAdminCommand implements Command
{
    use AdminCommandHelpers;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /**
     * @param Competition $competition
     */
    public function execute($competition)
    {
        $this->ensureAdminFeatureAvailable($competition);

        $user = User::firstWhere(['username' => (string) $this->request->get('invite_to')]);
        if (is_null($user)) {
            throw new Exception('کاربر مورد نظر یافت نشد');
        }
        if ($user->id == $competition->user_id) {
            throw new Exception('برگزار کننده مسابقه نمی‌تواند ادمین باشد');
        }
        if ($user->id == auth()->id()) {
            throw new Exception('امکان دعوت از خودتان وجود ندارد');
        }

        $permissions = $this->validatedPermissions();

        return DB::transaction(function () use ($competition, $user, $permissions) {
            // lock the competition's admin rows so two requests can not pass the limit together
            $rows = $competition->competitionAdmins()->lockForUpdate()->get();

            $existing = $rows->firstWhere('user_id', $user->id);
            if ($existing && in_array($existing->status, [CompetitionAdmin::STATUS_PENDING, CompetitionAdmin::STATUS_ACCEPTED], true)) {
                throw new Exception($existing->isPending()
                    ? 'دعوتنامه ادمین قبلا برای این کاربر ارسال شده است'
                    : 'این کاربر در حال حاضر ادمین مسابقه است');
            }

            $occupied = $rows->whereIn('status', [CompetitionAdmin::STATUS_PENDING, CompetitionAdmin::STATUS_ACCEPTED])->count();
            if ($occupied >= CompetitionAdminPermission::MAX_ADMINS) {
                throw new Exception('برای هر مسابقه حداکثر ' . CompetitionAdminPermission::MAX_ADMINS . ' ادمین می‌توان اضافه کرد');
            }

            $attributes = [
                'inviter_id'  => auth()->id(),
                'permissions' => $permissions,
                'status'      => CompetitionAdmin::STATUS_PENDING,
            ];

            // an earlier rejected/cancelled invite is re-sent (the observer notifies on status → pending)
            $existing
                ? $existing->update($attributes)
                : $competition->competitionAdmins()->create($attributes + ['user_id' => $user->id]);

            return [
                'ok'  => true,
                'msg' => 'دعوتنامه ادمین با موفقیت ارسال شد',
            ];
        });
    }
}
