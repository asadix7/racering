<?php

namespace App\Competition\Commands\Admin;

use App\Enums\CompetitionAdminPermission;
use App\Models\Competition\Competition;
use App\Models\CompetitionAdmin;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

trait AdminCommandHelpers
{
    protected Request $request;

    protected function ensureAdminFeatureAvailable(Competition $competition): void
    {
        if (!$competition->canUseAdminFeature()) {
            throw new Exception('مدیریت ادمین‌ها ویژه کاربران پرو است');
        }
    }

    /** @return string[] validated permission values (only "full" when full access is chosen) */
    protected function validatedPermissions(): array
    {
        $validator = Validator::make($this->request->all(), [
            'permissions'   => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', Rule::in(CompetitionAdminPermission::values())],
        ], [
            'permissions.required' => 'حداقل یک دسترسی انتخاب کنید',
            'permissions.min'      => 'حداقل یک دسترسی انتخاب کنید',
            'permissions.*.in'     => 'دسترسی انتخاب شده نامعتبر است',
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        $permissions = array_values(array_unique($this->request->get('permissions')));

        return in_array(CompetitionAdminPermission::FULL->value, $permissions, true)
            ? [CompetitionAdminPermission::FULL->value]
            : $permissions;
    }

    protected function findAdmin(Competition $competition, array $statuses): CompetitionAdmin
    {
        $admin = $competition->competitionAdmins()
            ->whereKey((int) $this->request->get('id'))
            ->whereIn('status', $statuses)
            ->first();

        if (is_null($admin)) {
            throw new Exception('ادمین مورد نظر یافت نشد');
        }

        return $admin;
    }
}
