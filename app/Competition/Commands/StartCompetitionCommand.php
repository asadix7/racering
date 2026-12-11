<?php

namespace App\Competition\Commands;

use App\Competition\Interfaces\Command;
use App\Enums\CompetitionLogStatus;
use App\Models\Competition\Competition;
use App\Models\Competition\Competition_logs;
use App\Notifications\StartCompetition;
use Carbon\Carbon;
use Illuminate\Http\Request;

class StartCompetitionCommand implements Command
{
    protected $user;
    protected $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }




    /**

     * @param  Competition $competition
     * @return array
     */
    public function execute($competition)
    {
        $this->user = Auth()->user();

        if ($competition->canStart()) {
            $competition->start_at = Carbon::now()->subMinute();
            // leave "signing up" right away instead of waiting for UpdateCompetitionStatusJob
            if ($competition->isNotEnded()) {
                $competition->status = $competition->startedStatus();
            }
            $competition->save();

            $competitionLog = Competition_logs::create([
                'competition_id' => $competition->id,
                'type'           => CompetitionLogStatus::Start,
                'data'           => "شروع مسابقه در " . verta($competition->start_at)->format('Y/n/j H:i'),
            ]);

            $this->user->notify(new StartCompetition($competition));


            return ['ok' => true, 'msg' => 'مسابقه شروع شد'];
        }
        if (!$competition->haveMatches()) {
            return [
                'ok'       => false,
                'msg'      => 'برای شروع مسابقه ابتدا باید قرعه‌کشی (یا گروه‌بندی) انجام شود. با تایید به تب مسابقات منتقل می‌شوید.',
                'redirect' => ['tab' => 'matches'],
            ];
        }
        return [
            'ok'  => false,
            'msg' => 'در حال حاضر این امکان وجود ندارد',
        ];
    }
}
