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
            if (request()->is('dashboard*')) {

                $user = Auth::user();

                $this->setMessageCount($user,$view);

                $this->setComplaintCount($user,$view);
            }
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

                $this->setMessageCount($user,$view);
                $presentable = User::query()
                    ->where('type', '<>', '0')->orderBy('rank', 'desc')->take(10)->get();
                $view->with('players', $presentable);

            }
        });
        View::composer('frontend.dashboard.suggested-users', function ($view) {
            $suggestedUsers = User::all()->random(6);
                $view->with('suggestedUsers', $suggestedUsers);

        });

    }

    private function setComplaintCount(?\Illuminate\Contracts\Auth\Authenticatable $user,$view)
    {
        /** @var ComplaintService $complaintService */
        $complaintService = app(ComplaintServiceInterface::class);
        $unreadComplaintCount = Optional($complaintService->countOfComplaint($user, ComplaintStatus::PENDING))->count;
        $view->with('unreadComplaintCount', $unreadComplaintCount);
    }

    private function setMessageCount(?\Illuminate\Contracts\Auth\Authenticatable $user, $view)
    {

        $unreadMessageCount = $user->chatReceived()
            ->withCount(["messages" => function ($query) {
                $query->where('seen', Message::UNREAD_MESSAGE);
            }])
            ->get()
            ->sum('messages_count');

        $view->with('unreadMessageCount', $unreadMessageCount);

    }
}
