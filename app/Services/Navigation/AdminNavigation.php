<?php

namespace App\Services\Navigation;

use App\Enums\ComplaintStatus;
use App\Enums\ReportStatusEnum;
use App\Models\Comment;
use App\Models\Complaint;
use App\Models\Competition\Competition;
use App\Models\Enums\CompetitionApprovalStatus;
use App\Models\FAQ;
use App\Models\FrozenAssets;
use App\Models\Team;
use App\Models\User;
use App\Services\UserReport\Interfaces\UserReportQueryInterface;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

/**
 * Shared, request-local navigation data for legacy and modern admin layouts.
 * Navigation visibility is not an authorization boundary; routes retain their middleware and policies.
 */
final class AdminNavigation
{
    /** @return list<array<string, mixed>> */
    public function items(?User $user): array
    {
        if (!$user || !$user->isAdmin()) {
            return [];
        }

        $items = [];
        foreach ($this->definitions() as $item) {
            $children = [];
            foreach ($item['children'] as $child) {
                if ($this->allows($user, $child['route'])) {
                    $children[] = $this->destination($child);
                }
            }

            $allowed = $this->allows($user, $item['route']);
            if (!$allowed && $children === []) {
                continue;
            }

            $item['children'] = $children;
            $item['url'] = $allowed ? route($item['route'], $item['parameters']) : null;
            if (!$allowed) {
                $item['route'] = null;
                $item['parameters'] = [];
                foreach ($children as $child) {
                    if ($child['url'] !== null) {
                        $item['route'] = $child['route'];
                        $item['parameters'] = $child['parameters'];
                        $item['url'] = $child['url'];
                        break;
                    }
                }
            }
            $item['count'] = $allowed && $item['badge'] !== null
                ? $this->count($user, $item['badge'])
                : 0;
            $items[] = $item;
        }

        return $items;
    }

    /**
     * Resolve the current section from visible destinations only. Exact names
     * win over family matches (e.g. comment reports versus comments).
     *
     * @param list<array<string, mixed>> $items
     */
    public function activeGroup(array $items, ?string $routeName): ?string
    {
        if ($routeName === null) {
            return null;
        }

        $best = null;
        $bestLength = 0;
        foreach ($items as $item) {
            foreach ([$item, ...$item['children']] as $destination) {
                $name = $destination['route'];
                if (!is_string($name)) {
                    continue;
                }
                if ($routeName === $name) {
                    return $item['id'];
                }
                if ($name === 'admin.home') {
                    continue;
                }
                $parts = explode('.', $name);
                $prefix = count($parts) > 2
                    ? implode('.', array_slice($parts, 0, -1)).'.'
                    : $name.'.';
                if (strlen($prefix) > $bestLength && str_starts_with($routeName, $prefix)) {
                    $best = $item['id'];
                    $bestLength = strlen($prefix);
                }
            }
        }

        return $best;
    }

    private function allows(User $user, string $name): bool
    {
        if (!Route::has($name)) {
            return false;
        }
        if ($name === 'admin.teams.index' && !Gate::forUser($user)->allows('manageSettings', Team::class)) {
            return false;
        }
        if ($user->isSuperAdmin() || $name === 'admin.home') {
            return true;
        }

        try {
            return $user->hasPermissionTo($name);
        } catch (PermissionDoesNotExist $exception) {
            return false;
        }
    }

    /** @param array<string, mixed> $item
     *  @return array<string, mixed>
     */
    private function destination(array $item): array
    {
        $item['url'] = $item['action'] === null ? route($item['route'], $item['parameters']) : null;

        return $item;
    }

    /** @return list<array<string, mixed>> */
    private function definitions(): array
    {
        return [
            $this->group('dashboard', 'داشبورد', 'fas fa-home', 'admin.home'),
            $this->group('users', 'کاربران', 'fe fe-users', 'admin.users.all', [
                $this->link('لیست کاربران', 'admin.users.all'),
                $this->link('افزودن کاربر', 'admin.users.create', action: 'create-user'),
            ]),
            $this->group('groups', 'گروه های مدیریتی', 'fe fe-users', 'admin.groups.list', [
                $this->link('لیست گروها', 'admin.groups.list'),
            ]),
            $this->group('tickets', 'تیکت ها', 'fe fe-message-square', 'admin.tickets', [
                $this->link('تیکت ها', 'admin.tickets'),
                $this->link('دسته بندی ها', 'admin.tickets.categories'),
            ], badge: 'tickets', tone: 'success'),
            $this->group('blog', 'بلاگ', 'fe fe-box', 'admin.blog.posts', [
                $this->link('لیست پست ها', 'admin.blog.posts'),
                $this->link('افزودن پست جدید', 'admin.blog.post.add'),
                $this->link('دسته بندی ها', 'admin.blog.categories'),
            ]),
            $this->group('pages', 'برگه ها', 'fe fe-layout', 'admin.pages.all', [
                $this->link('لیست برگه ها', 'admin.pages.all'),
                $this->link('افزودن برگه جدید', 'admin.pages.add'),
            ]),
            $this->group('games', 'بازی ها', 'fe fe-command', 'admin.games.all', [
                $this->link('لیست بازی ها', 'admin.games.all'),
                $this->link('افزودن بازی جدید', 'admin.games.add'),
                $this->link('دسته بندی ها', 'admin.games.categories'),
                $this->link('کنسول ها', 'admin.games.consoles'),
            ]),
            $this->group('teams', 'مدیریت تیم‌ها', 'fe fe-users', 'admin.teams.index'),
            $this->group('competitions', 'مسابقات', 'fe fe-award', 'admin.competitions.all', badge: 'competitions', tone: 'warning'),
            $this->group('menus', 'فهرست ها', 'fe fe-menu', 'admin.menus.all'),
            $this->group('discounts', 'کدتخفیف  ها', 'fe fe-menu', 'admin.discount.all'),
            $this->group('plans', 'تعرفه ها', 'fe fe-menu', 'admin.plans.all'),
            $this->group('faq', 'راهنمای کاربران', 'fe fe-help-circle', 'admin.faq.questions', [
                $this->link('سوالات', 'admin.faq.questions'),
                $this->link('دسته بندی ها', 'admin.faq.categories'),
            ], badge: 'faq', tone: 'secondary'),
            $this->group('notifications', 'اعلانات', 'fas fa-bell', 'admin.notifications.all', badge: 'notifications', tone: 'info'),
            $this->group('complaints', 'شکایت مسابقات', 'fas fa-bell', 'dashboard.complaints',
                parameters: ['type' => ComplaintStatus::ADMIN_CHECK->value], badge: 'complaints', tone: 'info'),
            $this->group('comment-reports', 'گزارش نظرات', 'fas fa-bell', 'admin.comments.reports'),
            $this->group('comments', 'نظرات', 'ti-comment-alt', 'admin.comments', [
                $this->link('همه', 'admin.comments', ['type' => '-1']),
                $this->link('درانتظاربررسی', 'admin.comments', ['type' => '0']),
                $this->link('تایید شده', 'admin.comments', ['type' => '1']),
            ], badge: 'comments', tone: 'warning'),
            $this->group('reports', 'ریپورت ها', 'ti-comment-alt', 'admin.reports', [
                $this->link('همه', 'admin.reports', ['status' => '-1']),
                $this->link('درانتظاربررسی', 'admin.reports', ['status' => '0']),
                $this->link('تایید شده', 'admin.reports', ['status' => '1']),
            ], badge: 'reports', tone: 'warning'),
            $this->group('visits', 'آمار', 'ti-bar-chart', 'admin.visits.all', [
                $this->link('آمار بازدید روزانه', 'admin.visits.all', ['type' => 'daily']),
                $this->link('آمار بازدید هفتگی', 'admin.visits.all', ['type' => 'weekly']),
                $this->link('آمار بازدید ماهانه', 'admin.visits.all', ['type' => 'monthly']),
                $this->link('آمار بازدید سالانه', 'admin.visits.all', ['type' => 'yearly']),
            ], parameters: ['type' => 'blogs']),
            $this->group('finance', 'سوابق مالی', 'ti-credit-card', 'admin.financial.all', [
                $this->link('لیست سفارشات', 'admin.financial.all'),
                $this->link('بلوکه شده ها', 'admin.frozenAssets.all'),
                $this->link('گزارش کیف پول', 'admin.wallTransactions.all'),
                $this->link('لیست درآمد', 'admin.income.all'),
            ]),
            $this->group('withdrawals', 'تسویه حساب ها', 'fas fa-bell', 'admin.withdraw.all', badge: 'withdrawals', tone: 'info'),
            $this->group('identity', 'احراز هویت ها', 'fas fa-bell', 'admin.identify.all', badge: 'identity', tone: 'info'),
            $this->group('rules', 'قوانین', 'fe fe-alert-octagon', 'admin.rules'),
            $this->group('locations', 'لوکیشن ها', 'fe fe-map-pin', 'admin.locations.all'),
            $this->group('settings', 'تنظیمات', 'fe fe-settings', 'admin.settings.all', [
                $this->link('تنظیمات اصلی', 'admin.settings.all'),
                $this->link('تنظیمات قالب', 'admin.settings.theme.all'),
                $this->link('سانسور', 'admin.badwords.all'),
            ]),
        ];
    }

    /** @param array<string, int|string> $parameters
     *  @return array<string, mixed>
     */
    private function link(string $label, string $route, array $parameters = [], ?string $action = null): array
    {
        return compact('label', 'route', 'parameters', 'action');
    }

    /** @param list<array<string, mixed>> $children
     *  @param array<string, int|string> $parameters
     *  @return array<string, mixed>
     */
    private function group(string $id, string $label, string $icon, string $route, array $children = [], array $parameters = [], ?string $badge = null, string $tone = 'neutral'): array
    {
        return compact('id', 'label', 'icon', 'route', 'children', 'parameters', 'badge', 'tone');
    }

    private function count(User $user, string $badge): int
    {
        return match ($badge) {
            'tickets' => $user->accessibleTickets()->where('status', '1')->count(),
            'competitions' => Competition::query()
                ->where(fn ($query) => $query->where('publish', 1)->where('approval_status', CompetitionApprovalStatus::PENDING))
                ->orWhereHas('revisions', fn ($query) => $query->where('status', CompetitionApprovalStatus::PENDING))->count(),
            'faq' => FAQ::where('status', 1)->count(),
            'notifications' => $user->notifications()->whereIn('type', collect(config('app.admin.notifications'))->pluck('class'))->whereNull('read_at')->count(),
            'complaints' => Complaint::where('status', ComplaintStatus::ADMIN_CHECK->value)->count(),
            'comments' => Comment::where('publish', 0)->count(),
            'reports' => (int) app(UserReportQueryInterface::class)->getReportsCountByStatus(ReportStatusEnum::PENDING->value),
            'withdrawals' => FrozenAssets::where(['type' => 'withdraw_request', 'status' => '1'])->count(),
            'identity' => User::awaitingIdentityReview()->count(),
            default => 0,
        };
    }
}
