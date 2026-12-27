<?php

namespace App\Services\Navigation;

use App\Enums\ComplaintStatus;
use App\Models\Team;
use App\Services\Complaint\ComplaintServiceInterface;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

/** Shared menu data only; route middleware and policies remain authoritative. */
final class DashboardNavigation
{
    /** Existing complaint/chat/notification count semantics for modern authenticated shells. */
    public function counts(User $viewer): array
    {
        $chatIds = \App\Models\Chat::query()->where('creator_id', $viewer->id)
            ->orWhere('receiver_id', $viewer->id)->pluck('id');
        return [
            'dashboard.complaints' => (int) optional(app(ComplaintServiceInterface::class)->countOfComplaint($viewer, ComplaintStatus::PENDING))->count,
            'chats' => \App\Models\Message::query()->whereIn('chat_id', $chatIds)
                ->where('from_id', '<>', $viewer->id)->where('seen', \App\Models\Message::UNREAD_MESSAGE)->count(),
            'dashboard.notifications' => $viewer->unreadNotifications()->whereIn('type', config('app.dashboard.notificationTypes', []))->count(),
        ];
    }

    /** Counts must belong to the authenticated viewer, not a viewed profile. */
    public function groups(?User $viewer, array $counts = []): array
    {
        if (!$viewer || !$viewer->exists) {
            return [];
        }

        $teams = config('teams.dashboard_enabled') && Gate::forUser($viewer)->allows('accessDashboard', Team::class);
        $definitions = [
            ['general', 'پیشخوان', [
                ['dashboard.user.profile', 'پروفایل من', 'users', ['dashboard.user.profile']],
                ['dashboard', 'پیشخوان', 'shield', ['dashboard']],
            ]],
            ['competitions', 'مسابقات', [
                ['dashboard.competitions.plays', 'لیست تورنومنت‌ها', 'gamepad-2', ['dashboard.competitions.plays*']],
                ['dashboard.competitions', 'مسابقات ایجاد شده توسط من', 'trophy', ['dashboard.competitions','dashboard.competitions.create*','dashboard.competitions.edit','dashboard.competitions.show']],
                ['dashboard.competitionCoupon.list', 'کد تخفیف شرکت‌کنندگان', 'credit-card', ['dashboard.competitionCoupon.*']],
                ['dashboard.banUsers', 'لیست محروم‌ها', 'shield', ['dashboard.banUsers*']],
                ['dashboard.matches', 'برنامه بازی‌های من', 'clock', ['dashboard.matches*']],
                ['dashboard.complaints', 'اعتراضات', 'circle-alert', ['dashboard.complaints*']],
                ['dashboard.awards', 'جوایز من', 'medal', ['dashboard.awards*']],
                ['dashboard.competitions.followings', 'مسابقات دنبال شده', 'trophy', ['dashboard.competitions.followings*']],
                ['dashboard.head-to-head', 'مقایسه بازیکنان', 'users', ['dashboard.head-to-head']],
            ]],
            ['finance', 'مالی', [
                ['dashboard.wallet', 'کیف پول', 'wallet', ['dashboard.wallet*']],
                ['dashboard.payments', 'سوابق مالی من', 'credit-card', ['dashboard.payments*']],
            ]],
            ['teams', 'تیم‌ها', [
                ['teams.public.index', 'مشاهده تیم‌ها', 'search', ['teams.public.*']],
                ['dashboard.teams.index', 'تیم‌های من', 'users', ['dashboard.teams.index','dashboard.teams.create','dashboard.teams.edit','dashboard.teams.captains.*','dashboard.teams.content.*','dashboard.teams.finance.*','dashboard.teams.match-operations.*','dashboard.teams.ownership.*','dashboard.teams.transfer.*']],
                ['dashboard.teams.membership.index', 'عضویت و دعوت‌ها', 'check', ['dashboard.teams.membership.*']],
                ['dashboard.teams.followed', 'تیم‌های دنبال‌شده', 'users', ['dashboard.teams.followed']],
            ]],
            ['social', 'ارتباطات', [
                ['dashboard.blogs.followings', 'پست‌های ذخیره شده', 'shield', ['dashboard.blogs.followings*']],
                ['dashboard.followings', 'دوستان من', 'users', ['dashboard.followings*']],
                ['dashboard.notifications', 'اعلانات', 'circle-alert', ['dashboard.notifications*']],
                ['chats', 'چت', 'users', ['chats*']],
                ['dashboard.tickets', 'پشتیبانی', 'circle-alert', ['dashboard.tickets*']],
            ]],
            ['account', 'حساب کاربری', [
                ['dashboard.settings', 'تنظیمات حساب کاربری', 'shield', ['dashboard.settings*']],
                ['dashboard.block.list', 'بلاک لیست', 'shield', ['dashboard.block.list*']],
                ['dashboard.logout', 'خروج از حساب', 'arrow-left', []],
            ]],
        ];

        $groups = [];
        foreach ($definitions as [$id, $label, $links]) {
            $items = [];
            foreach ($links as [$name, $text, $icon, $patterns]) {
                if (!Route::has($name)) {
                    continue;
                }
                if ($name === 'teams.public.index' && !config('teams.public_enabled')) {
                    continue;
                }
                if ($name === 'dashboard.teams.followed' && !config('teams.public_enabled')) {
                    continue;
                }
                if (str_starts_with($name, 'dashboard.teams.') && !$teams) {
                    continue;
                }
                $items[] = [
                    'route' => $name, 'label' => $text, 'icon' => $icon,
                    'href' => $name === 'dashboard.user.profile' ? $viewer->url() : route($name),
                    'active' => $patterns !== [] && request()->routeIs(...$patterns),
                    'locked' => $name === 'dashboard.competitionCoupon.list' && !$viewer->isVIP(),
                    'count' => in_array($name, ['dashboard.complaints','dashboard.notifications','chats'], true)
                        ? max(0, (int) ($counts[$name] ?? 0)) : 0,
                    'native' => !in_array($name, ['dashboard.teams.index','dashboard.teams.membership.index','dashboard.teams.followed'], true),
                ];
            }
            if ($items !== []) {
                $groups[] = ['id'=>$id, 'label'=>$label, 'items'=>$items, 'open'=>true];
            }
        }
        return $groups;
    }
}
