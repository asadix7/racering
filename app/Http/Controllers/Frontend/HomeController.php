<?php

namespace App\Http\Controllers\Frontend;

use App\Enums\CompetitionStatus;
use App\Enums\StatisticsReports;
use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Competition\Competition;
use App\Models\Console;
use App\Models\FrozenAssets;
use App\Models\Game;
use App\Models\Options;
use App\Models\User;

class HomeController extends Controller
{
    public function index()
    {
        $themeOptions = json_decode(Options::firstWhere('key', 'themeOptions')->value, true);


        $FrozenAssets = FrozenAssets::where('type', 'as_award')->sum('amount');


       $statisticsDisplayStatus =  $themeOptions['home']['statisticsDisplayStatus'] ?? 0 ;



       $statistics = [];
       if($statisticsDisplayStatus){

           foreach (StatisticsReports::cases() as  $report){

               $id = $report->value;
               $name = $report->label();

               $statisticsReports = $themeOptions['home']['statisticsReports'] ?? [] ;
               $value =  $statisticsReports[$id] ?? 0 ;

               if($value == 0){
                   $value = StatisticsReports::from($id)->getCount();
               }
               $data =  [
                   "title" => $name,
                   "count" => $value,
               ];
               array_push($statistics, $data);
           }


       }



        $consoles     = Console::whereNotNull('icon')->take(12)->get();
        // اسلایدر صفحه اصلی: مسابقات انتخاب شده توسط مدیریت، در غیر این صورت جدیدترین‌ها
        $sliderBase = fn () => Competition::visible()
                ->where('is_public', '1')
                ->where('status', '!=', CompetitionStatus::CANCELED)
                ->with(['participants.user']);

        $competitions = $sliderBase()
                ->where('show_in_slider', 1)
                ->orderByRaw('slider_order IS NULL, slider_order ASC')
                ->latest()
                ->take(7)
                ->get();

        if ($competitions->isEmpty()) {
            $competitions = $sliderBase()->latest()->take(7)->get();
        }

        $playersFrom = Game::whereIn('id', (array)config('app.theme.home.bestPlayers.from'))->get();
        $posts = BlogPost::where('publish', 1)
            ->latest()
            ->take(7)
            ->get();
        $topHosts = User::withCount('competitions')
            ->orderBy('competitions_count', 'desc')
            ->take(8)
            ->get();
        return view('frontend.home', [
            'consoles'     => $consoles,
            'statistics'   => $statistics,
            'competitions' => $competitions,
            'themeOptions' => $themeOptions['home']['support'],
            'playersFrom'  => $playersFrom,
            'posts'  => $posts,
            'topHosts'  => $topHosts,
        ]);
    }
}
