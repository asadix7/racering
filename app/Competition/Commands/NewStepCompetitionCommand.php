<?php

namespace App\Competition\Commands;

use App\Competition\CompetitionStrategyFactory;
use App\Competition\Interfaces\Command;
use App\Competition\Traits\Match\GroupRanking;
use App\Enums\CompetitionLogStatus;
use App\Events\CreateEliminationMatches;
use App\Models\Competition\Competition;
use App\Models\Competition\Competition_logs;
use App\Models\Competition\Elimination\Matches;
use App\Models\Participant;
use App\Models\User;
use App\Notifications\User\LoseTheMatchNotifications;
use App\Services\CompetitionService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NewStepCompetitionCommand implements Command
{
    use GroupRanking;


    /**
     * @var mixed
     */
    protected $user;
    protected $request;
    private $competition;

protected CompetitionService  $competitionService;


    /**
     * @param  mixed  $user
     */
    public function __construct(CompetitionService $competitionService, Request $request)
    {
        $this->competitionService = $competitionService;
        $this->request            = $request;
    }


    /**
     * @param  Request  $request
     * @param  Competition $competition
     * @return array
     */
    public function execute($competition)
    {
        $this->user = Auth()->user();
        if ($competition->is_team || Competition::query()->whereKey($competition->id)->where('is_team', 1)->exists()) {
            app(\App\Services\Competition\TeamCompetitionCycle::class)->advance($this->user, $competition);
            return ['ok' => true, 'msg' => 'نتایج تیمی با موفقیت ثبت شد'];
        }

        if (!$competition->canMakeNewStep()) {
            if ($competition->isLeague()) {
                $blocking = \App\Models\Competition\Leauge\LeagueWeek::where('competition_id', $competition->id)
                    ->whereHas('league_matches', fn ($q) => $q->whereNull('end_at'))
                    ->orderBy('week')->first();
                if ($blocking) {
                    throw new \App\Exceptions\MatchOrderException(
                        'تا زمانی که همه‌ی مسابقات هفته ' . $blocking->week . ' و هفته‌های بعد به پایان نرسیده، ثبت نهایی لیگ ممکن نیست. با تایید به هفته ' . $blocking->week . ' منتقل می‌شوید.',
                        ['tab' => 'matches', 'week_id' => $blocking->id]
                    );
                }
            }
            throw new Exception('شروط لازم (اتمام همه بازی ها) برای ثبت و وارد شدن به مرحله بعدی برقرار نیست ');
        }

        $this->competition = $competition;
        $this->makeNewStep($competition);


        return [
            'ok'  => true,
            'msg' => 'نتایج با موفقیت ثبت شد',
        ];
    }


    private function makeNewStep(Competition $competition)
    {
        //Handle Action by Types
        switch ($competition->WhatTypeOfMatchingIs()) {
            case CompetitionStrategyFactory::EliminationMatches:
                $this->finishEliminationMatch($competition);
                break;
            case CompetitionStrategyFactory::LeagueMatches:
                $this->finishLeagueMatch($competition);
                break;
            case CompetitionStrategyFactory::GroupingMatches:
                $this->finishGroupingMatch($competition);
                break;
            default:
                return true;
                break;
        }
    }

    protected function finishEliminationMatch(Competition $competition)
    {
        $currentStep = $competition->currentStep($competition);

        $newStep = $currentStep + 1;
        $matches = $competition->matches()->where(['step' => $currentStep])->get();

        //  dd($matches);e077f1d3-6f92-45a8-b748-352ecaec9187

        // Sort matches by creation time to maintain bracket order
        $sortedMatches = $matches->sortBy('created_at');

        //Find Alive Players and Losers in bracket order
        $winners = collect();
        $LoserPlayers = collect();

        /** @var Matches $match */
        foreach ($sortedMatches as $index => $match) {
            if (!is_null($match->winner) && $match->winner !== 'tie') {
                $winners->push([
                    'player' => $match->winner(),
                    'match_id' => $match->id,
                    'bracket_position' => $index // Use index as bracket position
                ]);
            }
            if (!is_null($loserData = $match->loser())) {
                $LoserPlayers->push($loserData);
            }
        }

        $this->invokeNotificationForLosersEliminationMatch($competition, $LoserPlayers);


        //Check Game finish  Create New Matches
        $isFinalStep = $sortedMatches->contains(fn (Matches $match) => $competition->isEliminationFinalMatch($match));

        if ($winners->count() === 1 && $isFinalStep) {
            // end tournament action
            if ($competition->endAction() === false) {
                throw new Exception('شرایط پایان مسابقه برقرار نیست. وضعیت بازی فینال را بررسی کنید.');
            }
            //    $this->setCompetitionLogsForEnding($competition);
        } else {
            //Save Records with proper bracket pairing
            $records = [];
            $isFinalRound = $winners->count() === 2;
            $third_match = $isFinalRound && $competition->third_place;
            // Pair winners in bracket order: (1st,2nd), (3rd,4th), (5th,6th), etc.
            // This ensures that winners from adjacent matches in the bracket face each other
            // Example: Winner of Match1 vs Winner of Match2, Winner of Match3 vs Winner of Match4
            for ($i = 0; $i < $winners->count(); $i += 2) {
                if($third_match){
                    $player1 = $LoserPlayers->get($i);
                    $player2 = $LoserPlayers->get($i + 1);
                    if ($player1 && $player2) {
                        $records[] = [
                            'step'     => $newStep,
                            'host_id'  => $player1['participant_id'],
                            'guest_id' => $player2['participant_id'],
                            'is_third_place' => 1,
                        ];
                    }
                }
                $player1 = $winners->get($i);
                $player2 = $winners->get($i + 1);

                if ($player1 && $player2) {
                    $records[] = [
                        'step'     => $third_match ? $newStep + 1 : $newStep,
                        'host_id'  => $player1['player']->id,
                        'guest_id' => $player2['player']->id,
                        'is_final' => $isFinalRound ? 1 : 0,
                    ];
                }



            }

            // Create matches one by one with incremental timestamps to maintain bracket order
            $newMatches = collect();
            $baseTime = now();

            foreach ($records as $index => $record) {
                // Add small time difference (seconds) to maintain proper bracket order
                $record['created_at'] = $baseTime->copy()->addSeconds($index);
                $record['updated_at'] = $record['created_at'];

                $match = $competition->matches()->create($record);
                $newMatches->push($match);
            }
            // Log bracket progression for debugging
            $this->logBracketProgression($currentStep, $sortedMatches, $winners, $newMatches);
        }

        $competition->placementCalculator();
    }

    /**
     * Debug method to log bracket progression
     */
    private function logBracketProgression($currentStep, $matches, $winners, $newMatches = null)
    {
        if (config('app.debug')) {
            \Log::info("Bracket Progression - Step {$currentStep}", [
                'current_matches' => $matches->map(function($match) {
                    return [
                        'id' => $match->id,
                        'host' => $match->host ? $match->host->displayName() : 'BYE',
                        'guest' => $match->guest ? $match->guest->displayName() : 'BYE',
                        'winner' => $match->winner(),
                        'created_at' => $match->created_at
                    ];
                }),
                'winners' => $winners->map(function($winner) {
                    return [
                        'player' => $winner['player']->displayName(),
                        'bracket_position' => $winner['bracket_position']
                    ];
                }),
                'new_matches' => $newMatches ? $newMatches->map(function($match) {
                    return [
                        'host' => $match->host ? $match->host->displayName() : 'BYE',
                        'guest' => $match->guest ? $match->guest->displayName() : 'BYE',
                    ];
                }) : null
            ]);
        }
    }


    protected function finishGroupingMatch(Competition $competition)
    {
        $groupCompetitionData = $this->competitionService->getDependencies()->getWinnerRulesManager()
            ->getGroupCompetitionData($competition);

        $count_of_each_group_goNext = $groupCompetitionData->count_of_each_group_goNext;


        $winnerRulesJson = $this->competitionService->getDependencies()->getWinnerRulesManager()
            ->getWinnerRulesFromCompetition($competition);

        $winnerRulesArray = (array)$winnerRulesJson;
        asort($winnerRulesArray);
        $priority = key($winnerRulesArray);


        // استخراج تمام گروه‌های مربوط به مسابقه
        $groups = $competition->CompetitionGroups()->with('matches')->get();

        $groupsRank = $this->runRatingForGroupMatches($groups, $priority);


        try {
            DB::transaction(function () use ($competition, $groups, $groupsRank, $count_of_each_group_goNext) {
                // Set Rank for Grouping matches before Change the Step of game to Elimination
//                $competition->setRankForParticipants();

                // Set Placement of participant after finishing Grouping matches
                $this->updateGroupCompetitionRates($groups, $groupsRank, $count_of_each_group_goNext);

                // Update Step of Competition To Elimination
                $this->competitionService->updateStepOfCompetition($competition);

                // Get Participants allowed to go to the next Step
                $topTeamsFromEachGroup = $this->getTopTeamsFromEachGroup($groupsRank, $count_of_each_group_goNext);

                // Collect participant IDs
                $participants = [];
                foreach ($topTeamsFromEachGroup as $groupName => $Players) {
                    $participants = array_merge($participants, array_column($Players, "participant_id"));
                }

                // Trigger Event for Elimination Matches
                event(new CreateEliminationMatches($participants, $competition));
            });

            $this->invokeNotificationForLosersGroupingMatch($competition, $groupsRank, $count_of_each_group_goNext);

        } catch (\Throwable $e) {
            // Log the error details
            Log::error('Error processing competition elimination step:', [
                'competition_id' => $competition->id ?? null,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Optionally re-throw the exception or return a specific error response
            throw $e; // Or handle it based on your application's needs

        }


        /*  foreach ($topTeamsFromEachGroup as $groupName => $Players) {
              foreach ($Players as $Player) {
                  $participantObjectModel = Participant::firstWhere(['id' => $Player["participant_id"]]);
                  // Create Elimination Game for Participants
                  event(new CreateEliminationMatches($participantObjectModel));
              }
          }*/

    }


    private function updateGroupCompetitionRates($groups, array $groupsRank, $count_of_each_group_goNext)
    {
        foreach ($groups as $group) {
            $rankings = $groupsRank[$group->group_name];
            // آپدیت کردن rank و allow_to_go_next_step برای هر شرکت کننده
            foreach ($rankings as $index => $ranking) {
                $participantId     = $ranking['participant_id'];
                $rank              = $index + 1; // چون شاخص‌ها از 0 شروع می‌شوند، برای rank از 1 شروع می‌کنیم
                $allowToGoNextStep = $rank <= $count_of_each_group_goNext ? 1 : 0; // فرض بر این است که دو نفر اول اجازه دارند به مرحله بعد بروند
                // پیدا کردن و به‌روزرسانی شرکت‌کننده در دیتابیس
                $participant = $group->participants()->find($participantId);
                if ($participant) {
                    $participant->pivot->rank                  = $rank;
                    $participant->pivot->allow_to_go_next_step = $allowToGoNextStep;
                    $participant->pivot->updated_at            = now();
                    $participant->pivot->save();
                }
            }
        }
    }



    protected function finishLeagueMatch(Competition $competition)
    {
        DB::transaction(function () use ($competition) {
            $competition->endAction();
        });

        // $this->setCompetitionLogsForEnding($competition);
    }

    private function setCompetitionLogsForEnding(Competition $competition)
    {
        $competitionLog = Competition_logs::create([
            'competition_id' => $competition->id,
            'type'           => CompetitionLogStatus::isEnd,
            'data'           => 'مسابقات  به اتمام رسید  ',
        ]);
    }

    private function invokeNotificationForLosersGroupingMatch(Competition $competition, array $groupsRank, $count_of_each_group_goNext)
    {
        $loserTeamsFromEachGroup = $this->getLoserTeamsFromEachGroup($groupsRank, $count_of_each_group_goNext);
        foreach ($loserTeamsFromEachGroup as $groupName => $Players) {
            foreach ($Players as $Player) {
                $userModelObject = User::firstWhere(['id' => $Player["userId"]]);
                $this->invokeNotificationForLoser($userModelObject, $competition);
            }
        }
    }
    private function invokeNotificationForLosersEliminationMatch(Competition $competition, Collection $LoserPlayers)
    {
        foreach ($LoserPlayers as $Player) {
            $userModelObject = User::firstWhere(['id' => $Player["user_id"]]);
            // Create Elimination Game for Participants
            $this->invokeNotificationForLoser($userModelObject, $competition);
        }
    }

    private function invokeNotificationForLoser($user, Competition $competition)
    {
        $user->notify(new LoseTheMatchNotifications($competition));
    }
}
