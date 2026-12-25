<?php

namespace App\Competition\Commands;

use App\Competition\Interfaces\Command;
use App\Models\Competition\Competition;
use App\Models\Competition\Competition_logs;
use App\Models\Competition\Leauge\LeagueMatch;
use App\Models\Competition\Leauge\LeagueWeek;
use App\Services\CompetitionService;
use Exception;
use Illuminate\Http\Request;

class DrawLeagueCompetitionCommand implements Command
{
    private CompetitionService $competitionService;
    protected $user;
    protected $request;
    public function __construct(CompetitionService $competitionService, Request $request)
    {
        $this->competitionService = $competitionService;
        $this->request            = $request;
    }

    public function execute($competition)
    {
        $this->user = Auth()->user();
        if ($competition->is_team || Competition::query()->whereKey($competition->id)->where('is_team', 1)->exists()) {
            app(\App\Services\Competition\TeamCompetitionDraw::class)->draw($this->user, $competition);
            return ['ok' => true, 'msg' => 'قرعه‌کشی تیمی انجام شد'];
        }

        $this->validate($competition);

        $this->invokeDrawing($competition);

        $competitionLog = Competition_logs::create([
            'competition_id' => $competition->id,
            'type'           => 1,
            'data'           => 'بازی های  هفته مشخص شد',
        ]);

        return [
            'ok'  => (bool)true,
            'msg' => ' با موفقیت هفته بندی انجام شد ',
         ];
    }
    protected function validate(Competition $competition)
    {
        // TODO : Check konam inaj ro
        if (!$competition->isLeague() || !$competition->canDrawing()) {
            throw new Exception("مجوز این کار رو ندارید");
        }
    }
    protected function fetchParticipants($competition)
    {
        $participants = $competition->participants()->with('participant')->orderByRaw('RAND()')->get();

        if (count($participants) <= 0) {
            throw new Exception("شرکت کننده ایی برای این مسابقه ثبت نشده  ");
        }

        return $participants;
    }
    protected function createLeagueMatchesSeparated($teams, $isDoubleRound = true)
    {
        // مثال استفاده
        //  $teams = ['Team A', 'Team B', 'Team C', 'Team D'];
        //  $isDoubleRound = true; // برای لیگ رفت و برگشتی true و برای فقط رفت false
        //   $matches = $this->createLeagueMatchesSeparated($teams, $isDoubleRound);
        $totalRounds = count($teams) - 1; // تعداد دورهای کامل برای بازی‌های رفت
        //  $isDoubleRound = count($matches) > $totalRounds; // بررسی آیا لیگ رفت و برگشتی است

        $numberOfTeams = count($teams);
        if ($numberOfTeams % 2 != 0) {
            // افزودن تیم فرضی برای حفظ تعادل
            $teams[] = null;
            $numberOfTeams++;
        }

        $matchesReturn     = [];
        $matchesFirstRound = [];
        $totalRounds       = $numberOfTeams - 1;
        $matchesPerRound   = $numberOfTeams / 2;

        for ($round = 0; $round < $totalRounds * ($isDoubleRound ? 2 : 1); $round++) {
            for ($match = 0; $match < $matchesPerRound; $match++) {
                $home = ($round + $match)                      % ($numberOfTeams - 1);
                $away = ($numberOfTeams - 1 - $match + $round) % ($numberOfTeams - 1);
                if ($match == 0) {
                    $away = $numberOfTeams - 1;
                }

                // تعیین اینکه آیا مسابقه جزو دور رفت یا برگشت است
                if ($round < $totalRounds) {
                    $matchesFirstRound[$round + 1][] = [$teams[$home], $teams[$away]];
                } else {
                    $matchesReturn[$round - $totalRounds + 1][] = [$teams[$away], $teams[$home]];
                }
            }
        }

        return ['firstRound' => $matchesFirstRound, 'returnRound' => $matchesReturn];
    }
    private function storeData(Competition $competition, array $matches)
    {
        $competition->LeagueWeeks()->delete();
        $competition->CompetitionLeagueMatches()->delete();

        foreach ($matches['firstRound'] as $week_way => $games) {
            // Create a new LeagueWeek instance
            $leagueWeek                 = new LeagueWeek();
            $leagueWeek->week           = $week_way;
            $leagueWeek->competition_id = $competition->id;
            $leagueWeek->save();

            // Save matches for the week
            foreach ($games as $game) {
                $match                  = new LeagueMatch();
                $match->competition_id  = $competition->id;
                $match->league_weeks_id = $leagueWeek->id;

                // Assuming $game is an array of participants
                $host  = $game[0];
                $guest = $game[1];

                $match->host_id  = $host->id;
                $match->guest_id = $guest->id;

                // Save other match details like scores, start time, etc.

                $match->save();
            }
        }
        foreach ($matches['returnRound'] as $week => $games) {
            // Create a new LeagueWeek instance
            $leagueWeek                 = new LeagueWeek();
            $leagueWeek->week           = $week_way + $week;
            $leagueWeek->competition_id = $competition->id;
            $leagueWeek->save();

            // Save matches for the week
            foreach ($games as $game) {
                $match                  = new LeagueMatch();
                $match->competition_id  = $competition->id;
                $match->league_weeks_id = $leagueWeek->id;

                // Assuming $game is an array of participants
                $host  = $game[0];
                $guest = $game[1];

                $match->host_id  = $host->id;
                $match->guest_id = $guest->id;

                // Save other match details like scores, start time, etc.

                $match->save();
            }
        }
    }

    public function invokeDrawing(Competition $competition)
    {
        if ($competition->is_team || Competition::query()->whereKey($competition->id)->where('is_team', 1)->exists()) {
            throw new Exception('قرعه‌کشی تیمی فقط از مسیر اختصاصی مجاز است.');
        }
        $participants = $this->fetchParticipants($competition);

        if (count($participants) % 2 != 0) {
            throw new Exception("تعداد افراد حاضر در لیگ باید زوج باشد ");
        }

        $matches = $this->createLeagueMatchesSeparated($participants);


        $this->storeData($competition, $matches);
    }
}
