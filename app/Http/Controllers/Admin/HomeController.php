<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChartData;
use App\Models\Comment;
use App\Models\Competition\Competition;
use App\Models\Event;
use App\Models\FrozenAssets;
use App\Models\Order;
use App\Models\ReportComment;
use App\Models\Ticket;
use App\Models\Tweet;
use App\Models\User;
use App\Models\UserReport;

class HomeController extends Controller
{
    public function index()
    {
        $results = [];
        $values  = [
            date('Y-m-d H:i:s', time() - 2592000), //one month ago date
            date('Y-m-d H:i:s', time() - (2592000 * 2)), //two months ago date
        ];
        // محاسبه درآمد ماه فعلی
        $payments                              = Order::where('status', 2)->where('created_at', '>=', $values[0])->get();
        $results['interest']                   = [];
        $results['interest']['income']         = 1;
        $results['interest']['income_integer'] = 1;
        if (count($payments) > 0) {
            $results['interest']['income'] = 0;
            foreach ($payments as $payment) {
                //                $results['interest']['income'] += ($payment->amount * $payment->fee) / 100;
            }
            $results['interest']['income_integer'] = $results['interest']['income'];
            $results['interest']['income']         = number_format($results['interest']['income']) . " تومان";
        } else {
            $results['interest']['income'] = "بدون درآمد";
        }

        // محاسبه درصد تغییر ماهانه درآمد
        $payments = Order::whereBetween('created_at', [$values[1], $values[0]])->where('status', 2)->get();
        if (count($payments) > 0) {
            $income_history = 0;
            foreach ($payments as $payment) {
                $income_history += ($payment->payed * $payment->fee) / 100;
            }
            $results['interest']['percent'] = 0;
            if ($results['interest']['income_integer'] > 0) {
                $results['interest']['percent'] = abs(($results['interest']['income_integer'] - $income_history) / $results['interest']['income_integer'] * 100);
            }
            if ($income_history < $results['interest']['income_integer']) {
                $results['interest']['type'] = ['class' => 'text-success', 'افزایش'];
            } else {
                $results['interest']['type'] = ['class' => 'text-danger', 'کاهش'];
            }
        } else {
            $results['interest']['percent'] = 0;
            $results['interest']['type']    = ['class' => 'text-success', 'بدون تغییر'];
        }

        //تعداد مسابقات ماه فعلی
        $currentMonthCompetitions = Competition::where('created_at', '>=', $values[0])->count();

        // محاسبه درصد تغییر ماهانه تعداد مسابقات
        $comp_history = Competition::whereBetween('created_at', [$values[1], $values[0]])->get();

        $count = count($comp_history);
        if ($count > 0 && isset($results['competitions']) && $results['competitions']['count'] > 0) {
            $results['competitions']['percent'] = abs(($results['competitions']['count'] - $count) / $results['competitions']['count'] * 100);
            if ($count < $results['competitions']['count']) {
                $results['competitions']['type'] = ['class' => 'text-success', 'افزایش'];
            } else {
                $results['competitions']['type'] = ['class' => 'text-danger', 'کاهش'];
            }
        } else {
            $results['competitions']['percent'] = 0;
            $results['competitions']['type']    = ['class' => 'text-success', 'بدون تغییر'];
        }

        //تعداد ایونت های ماه فعلی
        $currentMonthEvents = Event::where('created_at', '>=', $values[0])->count();

        // محاسبه درصد تغییر ماهانه تعداد مسابقات
        $events_history = Event::whereBetween('created_at', [$values[1], $values[0]])->get();
        $count          = count($events_history);
        if ($count > 0 && isset($results['events']) && $results['events']['count'] > 0) {
            $results['events']['percent'] = abs(($results['events']['count'] - $count) / $results['events']['count'] * 100);
            if ($count < $results['events']['count']) {
                $results['events']['type'] = ['class' => 'text-success', 'افزایش'];
            } else {
                $results['events']['type'] = ['class' => 'text-danger', 'کاهش'];
            }
        } else {
            $results['events']['percent'] = 0;
            $results['events']['type']    = ['class' => 'text-success', 'بدون تغییر'];
        }

        //دریافت لیست 5 کاربر آخر
        $limit     = 5;
        $lastUsers = User::orderBy('id', 'DESC')->skip(0)->take($limit)->get();

        // مسابقات در انتظار شروع
        $pendingCompetitions = Competition::whereBetween('created_at', [date('Y-m-d H:i:s', time() - (86400)), date('Y-m-d H:i:s', time())])->where('status', array_values(config('app.competitionStatuses'))[0]['status_id'])->get();

        // تعداد تیکت های پاسخ داده نشده
        $tickets                      = []; //Ticket::where('ticket_status','<>','0')->where('ticket_status','<>','1')->get();
        $results['remaining_tickets'] = count($tickets);

        // دریافت لیست 2 ایونت آخر
        $limit      = 2;
        $lastEvents = Event::orderBy('id', 'DESC')->skip(0)->take($limit)->get();

        // 4 تا از آخرین مسابقات قرار گرفته
        $limit            = 4;
        $lastCompetitions = Competition::orderBy('id', 'DESC')->skip(0)->take($limit)->get();

        // دریافت داده نمودار
        $chart_id                     = 1;
        $capacity                     = ChartData::where('chart_id', '=', $chart_id)->firstWhere('key', '=', 'capacity');
        $results['chart']['capacity'] = json_decode($capacity->value);
        $dataset                      = ChartData::where('chart_id', '=', $chart_id)->firstWhere('key', '=', 'dataset');
        $results['chart']['dataset']  = json_decode($dataset->value);

//        لیست 10 تسویه حساب اخر با امکان لینک به صفحه تسویه
        $checkouts = FrozenAssets::with('user')
            ->where('type', 'withdraw_request')
            ->where('status', 1)     // pending
            ->latest()
            ->take(10)
            ->get();
        //    Latest 10 identify requests
            $usersQuery = User::query()
                // گروه کردن شرط‌ها برای مدارک هویتی و کارت‌های بانکی
                ->where(function ($query) {
                    $query->whereHas('identity', function ($q) {
                        $q->where('status', '=', 0);  // فیلتر مدارک هویتی با وضعیت 0
                    })
                        ->orWhereHas('cards', function ($q) {
                            $q->where('status', '=', 0);  // فیلتر کارت‌های بانکی با وضعیت 0
                        });
                })->whereHas('meta',function ($q){
                    $q->where('key','identified')->where('value','0');
                })->with('meta',function ($q){
                    $q->where('key','identified')->where('value','0');
                }
                );

        $identifyRequests = $usersQuery->latest()->get();
//    Latest 10 tickets
    $tickets = Ticket::visibleToAdmin()->where('status',1)->latest()->take(10)->get();

//    Latest 10 user reports
    $userReports = UserReport::with(['reporter', 'reportedUser'])  // reportable is User
    ->where('status',0)
    ->latest()
        ->take(10)
        ->get();

//    Latest 10 post and comment reports

    $postReports = ReportComment::with(['user', 'reportable'])  // reportable is Tweet and Comment
        ->latest()
        ->take(10)
        ->get();

        return view('admin.home', compact(
            'results',
            'currentMonthCompetitions',
            'currentMonthEvents',
            'pendingCompetitions',
            'lastUsers',
            'lastEvents',
            'lastCompetitions',
            'checkouts',
            'identifyRequests',
            'tickets',
            'userReports',
            'postReports'
            ));
    }
}
