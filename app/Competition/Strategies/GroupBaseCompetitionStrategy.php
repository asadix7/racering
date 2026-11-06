<?php

namespace App\Competition\Strategies;

use App\Competition\abstracts\BaseCompetitionStrategy;
use App\Competition\CompetitionDependencies;
use App\Competition\CompetitionStrategyFactory;
use App\Competition\Interfaces\CompetitionBracketView;
use App\Competition\Traits\Match\GroupRanking;
use App\Models\Competition\Competition;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;

class GroupBaseCompetitionStrategy extends BaseCompetitionStrategy implements CompetitionBracketView
{
    use GroupRanking;

    const POINT_FOR_WIN_EACH_GAME = 3 ;
    const POINT_FOR_DRAW_EACH_GAME = 1 ;


    protected  $groups ;


    public function __construct(CompetitionDependencies $dependencies)
    {
        parent::__construct($dependencies);
    }

    public function postStoreActions(Competition $competition, $data, User $user)
    {
        $this->addGroupDataTocCompetition($competition, $data);
        $this->addWinnerRulesToCompetition($competition, $data);
    }

    protected function postUpdateActions(Competition $competition, array $data, User $user)
    {
        // Repeating the addition of group data and winner rules on update.
        $this->addGroupDataTocCompetition($competition, $data);
        $this->addWinnerRulesToCompetition($competition, $data);
    }

    private function addGroupDataTocCompetition(Competition $competition, array $data)
    {
        // Only proceed if the necessary data is present.
        if (!isset($data['count_of_each_group_members'])) {
            return false;
        }

        $groupData = [
            "count_of_each_group_members" => $data['count_of_each_group_members'],
            "count_of_each_group_goNext"  => $data['count_of_each_group_goNext'],
            "count_of_group"              => $data['count_of_group'],
        ];

        return   $competition->meta()->updateOrCreate(
            ['key' => 'groupCompetitionData'],
            ['value' => collect($groupData)->toJson()]
        );
    }

    private function addWinnerRulesToCompetition(Competition $competition, array $data)
    {
        // Delegates the addition of winner rules to the winner rules manager.
        $this->getDependencies()->getWinnerRulesManager()->addWinnerRulesToCompetition($competition, $data);
    }


    public function renderView($params = [])
    {
        return view('frontend.dashboard.CompetitionsTypes.group-tournament', $params)->render();
    }

    public function renderMatchView($params = [])
    {
        /** @var Competition $competition */
        $competition         = $params["competition"];
        $groups              = $competition->CompetitionGroups()->get();
        $groupMatchesDetails = $groups->map(function ($group) {
            return [
                'group_id'   => $group->id,
                'group_name' => $group->group_name,
                'matches'    => $group->matches,
                'end_time'   => $group->end_at,
            ];
        });

        $competition = $params["competition"];

        // Fetching and ordering the matches associated with the competition.
        $matches = $competition->matches()->orderByRaw('ISNULL(end_at), end_at ASC')->get();

        $nextStep = "";

        if ($competition->step == CompetitionStrategyFactory::FinishGroupingMatchesStep) {
            // Returning the HTML content for the elimination matches view.
            $nextStep = view('frontend.dashboard.CompetitionsTypes.Matches.EliminationMatches', [
                'competition' => $competition,
                'matchesList'     => $matches->groupBy("step"),
                'isGrouping'  => true,
            ])->render();

        }

        // Points per participant inside its group (group cards on the manage page)
        $groupPoints = [];
        foreach ($groups as $group) {
            try {
                foreach ($this->calculateGroupRankings($group->matches) as $participantId => $row) {
                    $groupPoints[$participantId] = $row['points'];
                }
            } catch (\Throwable $e) {
                // a group without valid matches yet simply shows 0 points
            }
        }

        return   view('frontend.dashboard.CompetitionsTypes.Matches.GroupMatches', [
            'competition'  => $competition,
            'groupPoints'  => $groupPoints,
            'groupMatches' => $groupMatchesDetails,
            'groups'       => $groups ?? [],
            'currentUser'  => Auth()->user(),
            'step'         => 1,
            'nextStep'     => $nextStep,
        ])->render();
    }


    public function renderBracketView(Competition $competition, Collection $matches, $params = [])
    {

        if ($competition->step != CompetitionStrategyFactory::FinishGroupingMatchesStep) {
            return  "";
        }

        // Returning the HTML content for the elimination matches view.
        return   view('frontend.layouts.Competition.EliminationInfo.BracketTab', [
            'competition' => $competition,
            'matches'     => $matches,
        ])->render();
    }


    public function getGroups(): Collection
    {
        return $this->groups;
    }
    public function setGroups(Competition $competition): void
    {

        $this->groups = $competition->CompetitionGroups()->with([
            'matches',
            'participants' => function ($query) {
                $query->withPivot('rank')->orderBy('pivot_rank');
            }
        ])->get();

    }



    public function renderResultTabView(Competition $competition, Collection $matches, $params = [])
    {
        $this->setGroups($competition);

        $isInEliminationStep = $competition->step == CompetitionStrategyFactory::FinishGroupingMatchesStep;

        $groups              = $this->getGroups();
        $matches             = $isInEliminationStep
            ? $this->processEliminationMatches($matches, $groups, $competition)
            : $this->processGroupingMatches($matches);

        $groupMatchesDetails = $this->prepareGroupMatchesDetails($competition, $groups);

        return view('frontend.layouts.Competition.GroupingInfo.ResultTab', [
            'competition'         => $competition,
            'groupMatchesDetails' => $groupMatchesDetails,
            'groupsRank'          => $matches['groupsRank'] ?? [],
            'isInEliminationStep' => $isInEliminationStep,
            'matches'             => $matches['matches'],
        ])->render();
    }

    protected function processEliminationMatches($matches, $groups, $competition)
    {
        $priority   = $this->getDependencies()->getWinnerRulesManager()->getWinnerPriorityRulesFromCompetition($competition);
        $groupsRank = $this->runRatingForGroupMatches($groups, $priority);
        return [
            'matches'    => $matches ?? [],
            'groupsRank' => collect($groupsRank)->mapWithKeys(function ($ranksData, $name) {
                return [$name => array_column($ranksData, null, "userId")];
            })->toArray(),
        ];
    }

    protected function processGroupingMatches($matches)
    {
        return [
            'matches' => $matches->sortByDesc("group_competition_id")->groupBy("group_competition_id") ?? [],
        ];
    }

    protected function prepareGroupMatchesDetails($competition, $groups)
    {
        return $groups->map(function ($group) use ($competition) {
            $baseDetails = [
                'group_id'     => $group->id,
                'group_name'   => $group->group_name,
                'matches'      => $group->matches,
                'participants' => $group->participants,
                'end_time'     => $group->end_at,
            ];

            if ($competition->step == CompetitionStrategyFactory::FinishGroupingMatchesStep) {
                return $baseDetails;
            }

            $baseDetails['time'] = $group->end_at
                ? verta($group->end_at)->format('l d %B Y - H:i')
                : "";

            return $baseDetails;

        })->toArray();
    }

    public function getRankedParticipantIds(Competition $competition): array
    {
        [$overallRank] = $this->getGroupMatchesDetails($competition);
        $result = [];
        foreach ($overallRank as $position => $entry) {
            $result[$entry['participant_id']] = $position + 1;
        }
        return $result;
    }

    public function renderRankingTabView(Competition $competition, Collection $matches, $params = [])
    {
        // دریافت جزئیات گروه‌ها
        [$overallRank, $groupMatchesDetails] = $this->getGroupMatchesDetails($competition);


        if (!empty($groupMatchesDetails)) {

            $isInEliminationStep = ($competition->step == CompetitionStrategyFactory::FinishGroupingMatchesStep);

            $participants = $competition->participants()->orderBy('placement', 'ASC')->get();

            // Returning the HTML content for the elimination matches view.
            return view('frontend.layouts.Competition.GroupingInfo.RankingTab', [
                'competition'         => $competition,
                'groupMatchesDetails' => $groupMatchesDetails,
                'overallRank' => $overallRank,
                'participants'        => $participants,
                'isInEliminationStep' => $isInEliminationStep,
            ])->render();
        }

        // اگر داده‌های گروه‌ها موجود نبود، استفاده از حالت پیش‌فرض
        return $this->renderBaseRankingTabView($competition, $matches, $params);
    }



    protected function getGroupMatchesDetails($competition)
    {
        $groups = $this->getGroups();

        $priority = $this->getDependencies()->getWinnerRulesManager()->getWinnerPriorityRulesFromCompetition($competition);
        $groupsRank = $this->runRatingForGroupMatches($groups, $priority);
        $overallRank= array_map(function ($participant){
            $participant['points'] = ((($participant['participant']->countWins()) * 3) + $participant['participant']->countDraws());
            return $participant;
        },Arr::flatten($groupsRank,1));
        $overallRank = $this->sortGroups($overallRank,$priority);

        return [$overallRank,$groups->map(function ($group) use ($groupsRank) {
            $rankData = $groupsRank[$group->group_name] ?? [];
            $rankPositions = array_flip(array_column($rankData, 'participant_id'));

            // The relation is loaded using the persisted pivot rank, which may be
            // stale while matches are in progress. Display participants in the
            // same order as the freshly calculated points table instead.
            $participants = $group->participants
                ->sortBy(function ($participant) use ($rankPositions) {
                    return $rankPositions[$participant->id] ?? PHP_INT_MAX;
                })
                ->values();

            return [
                'group_id'     => $group->id,
                'group_name'   => $group->group_name,
                'matches'      => $group->matches,
                'participants' => $participants,
                'rank_data'    => $rankData,
                'end_time'     => $group->end_at,
            ];
        })->toArray()];
    }



    protected function getGroupMatchesDetailsOld($competition)
    {
        $groups   = $this->getGroups();

        $groupsRankData      = [];

        $priority   = $this->getDependencies()->getWinnerRulesManager()
            ->getWinnerPriorityRulesFromCompetition($competition);
        // استخراج تمام گروه‌های مربوط به مسابقه
        $groupsRank = $this->runRatingForGroupMatches($groups, $priority);
        foreach ($groupsRank as $name => $ranksData) {
            $groupsRankData[$name] = array_column($ranksData, null, "userId");
        }


        if ($competition->step == CompetitionStrategyFactory::FinishGroupingMatchesStep) {


            $isInEliminationStep = true;
            $groupMatchesDetails = $groups->map(function ($group) {
                return [
                    'group_id'     => $group->id,
                    'group_name'   => $group->group_name,
                    'matches'      => $group->matches,
                    'participants' => $group->participants,
                    'end_time'     => $group->end_at,
                ];
            });

        }
        else {
            $groupMatchesDetails = $groups->mapWithKeys(function ($group) {
                return [$group->id => [
                    'group_id'     => $group->id,
                    'group_name'   => $group->group_name,
                    'name' => $group->group_name,
                    'matches'      => $group->matches,
                    'participants' => $group->participants(),
                    'end_time'     => $group->end_at,


                    'time' => is_null($group->end_at) ? "" : verta($group->end_at)->format('l d %B Y - H:i'),
                ]];
            })->toArray();
        }

        return $groupMatchesDetails;
    }


    protected function addParticipantData(Competition $competition, $participants)
    {
        foreach ($participants as $key => $participant) {
            $participants[$key]["participant"] = $competition->participants()
                ->where("id", $participant["participant_id"])->first();
        }
        return $participants;
    }

    private function sortGroups(array $rankings, $priority)
    {

        if ($priority == "face_to_face_game") {
            usort($rankings, function ($a, $b) {
                // اولویت با امتیازات
                if ($a['points'] != $b['points']) {
                    return $b['points'] - $a['points'];
                }

                // اگر امتیازات مساوی بود، بررسی نتایج بازی‌های رو در رو
                if ($a['headToHead'] != $b['headToHead']) {
                    return $b['headToHead'] - $a['headToHead'];
                }

                // در نهایت، استفاده از تفاضل گل برای تعیین رتبه
                return $b['goalDifference'] - $a['goalDifference'];
            });
        } else {
            usort($rankings, function ($a, $b) {
                // اولویت با امتیازات
                if ($a['points'] != $b['points']) {
                    return $b['points'] - $a['points'];
                }

                // اگر امتیازات مساوی بود، بررسی نتایج بازی‌های رو در رو
                if ($a['goalDifference'] != $b['goalDifference']) {
                    return $b['goalDifference'] - $a['goalDifference'];
                }
                // در نهایت، استفاده از تفاضل گل برای تعیین رتبه
                return $b['headToHead'] - $a['headToHead'];
            });
        }
        return $rankings;
    }


}
