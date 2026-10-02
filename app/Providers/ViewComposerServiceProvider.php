<?php

// App\Providers\ViewComposerServiceProvider.php

namespace App\Providers;

use App\Enums\ComplaintStatus;
use App\Enums\ReportStatusEnum;
use App\Models\Message;
use App\Models\User;
use App\Services\Complaint\ComplaintService;
use App\Services\Complaint\ComplaintServiceInterface;
use App\Services\UserReport\Interfaces\UserReportQueryInterface;
use App\Services\UserReport\Query\UserReportQueryService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class ViewComposerServiceProvider extends ServiceProvider
{
    public function boot()
    {

    }

    public function register()
    {
        View::composer('frontend.dashboard.layouts.sidebar', function ($view) {
            $user = Auth::user();

            $view->with('user', $user);
            $this->setMessageCount($user, $view);
            $this->setComplaintCount($user, $view);
        });

        View::composer('admin.layouts.sidemenu', function ($view) {
            if (request()->is('admin*')) {

                /** @var UserReportQueryService $userReportQueryService */
                $userReportQueryService = app(UserReportQueryInterface::class);
                $unreadReportsCount  =   $userReportQueryService->getReportsCountByStatus(ReportStatusEnum::PENDING->value);

                $view->with('unreadReportsCount', $unreadReportsCount);

            }
        });
        View::composer('frontend.dashboard.layouts.left-sidebar', function ($view) {
            if (request()->is('dashboard*')) {

                $user = Auth::user();

                $this->setMessageCount($user, $view);
                $this->setComplaintCount($user, $view);
                $presentable = User::query()
                    ->where('type', '<>', '0')->orderBy('rank', 'desc')->take(10)->get();
                $view->with('players', $presentable);

                $followingIds = $user
                    ? $user->liked()->where(['action' => 'follow', 'likeable_type' => 'User'])->pluck('likeable_id')->toArray()
                    : [];

                $suggestedUsers = User::query()
                    ->where('id', '<>', optional($user)->id)
                    ->whereNotIn('id', $followingIds)
                    ->inRandomOrder()
                    ->take(5)
                    ->get();
                $view->with('suggestedUsers', $suggestedUsers);

            }
        });
        View::composer('frontend.dashboard.suggested-users', function ($view) {
            $user = Auth::user();
            $followingIds = $user
                ? $user->liked()->where(['action' => 'follow', 'likeable_type' => 'User'])->pluck('likeable_id')->toArray()
                : [];

            $suggestedUsers = User::query()
                ->where('id', '<>', optional($user)->id)
                ->whereNotIn('id', $followingIds)
                ->inRandomOrder()
                ->take(20)
                ->get();
            $view->with('suggestedUsers', $suggestedUsers);
            $view->with('followingIds', $followingIds);
        });

    }

    private function setComplaintCount(?\Illuminate\Contracts\Auth\Authenticatable $user,$view)
    {
        if (is_null($user)) {
            $view->with('unreadComplaintCount', 0);
            return;
        }
        /** @var ComplaintService $complaintService */
        $complaintService = app(ComplaintServiceInterface::class);
        $unreadComplaintCount = Optional($complaintService->countOfComplaint($user, ComplaintStatus::PENDING))->count;
        $view->with('unreadComplaintCount', $unreadComplaintCount);
    }

    private function setMessageCount(?\Illuminate\Contracts\Auth\Authenticatable $user, $view)
    {
        if (is_null($user)) {
            $view->with('unreadMessageCount', 0);
            return;
        }

        $chatIds = \App\Models\Chat::where('creator_id', $user->id)
            ->orWhere('receiver_id', $user->id)
            ->pluck('id');

        $unreadMessageCount = \App\Models\Message::whereIn('chat_id', $chatIds)
            ->where('from_id', '<>', $user->id)
            ->where('seen', \App\Models\Message::UNREAD_MESSAGE)
            ->count();

        $view->with('unreadMessageCount', $unreadMessageCount);

    }
}
