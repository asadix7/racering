<?php

namespace App\Console;

use App\Jobs\SendInactiveUserNotificationJob;
use App\Jobs\UpdateCompetitionStatusJob;
use App\Models\ChartData;
use App\Models\Competition\Competition;
use App\Models\Order;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Log;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        //
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {

        $schedule->command('sitemap:generate --ping')->everyMinute()->withoutOverlapping();

        $schedule->call(function () {


            // برای دریافت داده های نمودار نسبت شرکت کننده ها به ظرفیت کل مسابقات
            $chart_id     = 1;
            $competitions = Competition::where('status', '=', '2')->orWhere('status', '3')->orWhere('status', '4')->whereBetween('created_at', [date('Y-m-d H:i:s', time()), date('Y-m-d H:i:s', time() - 2592000)])->get();
            $value        = 0;
            foreach ($competitions as $competition) {
                $jsonData = json_decode($competition->plans, true);
                $value += isset($jsonData['capacity']) ? $jsonData['capacity'] : 0;
            }
            $capacity = ChartData::where('chart_id', '=', $chart_id)->where('key', '=', 'capacity')->first();
            $data     = json_decode($capacity->value);
            if (count($data) > 12) {
                unset($data[0]);
            }
            $data[]          = ['month' => verta()->format('%B'), 'value' => $value];
            $capacity->value = json_encode(array_values($data));
            $capacity->save();
            $orders  = Order::where('status', '=', '2')->OrWhere('status', '1')->whereBetween('created_at', [date('Y-m-d H:i:s', time()), date('Y-m-d H:i:s', time() - 2592000)])->get();
            $value   = count($orders);
            $dataset = ChartData::where('chart_id', '=', $chart_id)->where('key', '=', 'dataset')->first();
            $data    = json_decode($dataset->value);
            if (count($data) > 12) {
                unset($data[0]);
            }
            $data[]         = ['month' => verta()->format('%B'), 'value' => $value];
            $dataset->value = json_encode(array_values($data));
            $dataset->save();


        })->everyMinute();

        $schedule->command('orders:expire-pending')->everyTenMinutes()->withoutOverlapping();
        $schedule->job(new UpdateCompetitionStatusJob)->everyMinute();
        $schedule->command('matches:auto-confirm')->everyMinute()->withoutOverlapping();
        $schedule->job(new SendInactiveUserNotificationJob)->daily();


    }



    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
