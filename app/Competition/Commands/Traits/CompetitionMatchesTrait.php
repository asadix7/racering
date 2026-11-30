<?php

namespace App\Competition\Commands\Traits;

use App\Competition\CompetitionStrategyFactory;
use App\Models\Competition\Competition;
use App\Models\Competition\Elimination\Matches;
use App\Models\Competition\Grouping\GroupMatch;
use App\Models\Competition\Leauge\LeagueMatch;
use App\Models\Participant;
use Exception;

trait CompetitionMatchesTrait
{
    public function ListOfAllMatches($type, $competition_id = null)
    {
        switch ($type) {
            case CompetitionStrategyFactory::ELIMINATION_TYPE_NUMBER:
                $matches = Matches::where(function ($query) use ($competition_id) {
                    if ($competition_id) {
                        $query->where('competition_id', $competition_id);
                    }
                })->latest();
                break;
            case CompetitionStrategyFactory::LEAGUE_TYPE_NUMBER:
                $matches = LeagueMatch::where(function ($query) use ($competition_id) {
                    if ($competition_id) {
                        $query->where('competition_id', $competition_id);
                    }
                })->latest();
                break;
            case CompetitionStrategyFactory::GROUP_TYPE_NUMBER:
                $matches = GroupMatch::where(function ($query) use ($competition_id) {
                    if ($competition_id) {
                        $query->where('competition_id', $competition_id);
                    }
                })->latest();
                break;
            default:
                $matches = collect(); // استفاده از یک Collection خالی برای همگن‌سازی با دیگر شاخه‌ها
        }
        return $matches;
    }
    public function ListOfMatchesWithParticipationIds($type, $participantIds)
    {
        $matches = $this->ListOfAllMatches($type);

        if (!empty($participantIds) && $matches->count() > 0) {
            $matches->where(function ($query) use ($participantIds) {
                $query->whereIn('host_id', $participantIds)
                    ->orWhereIn('guest_id', $participantIds);
            })->latest();
        } else {
            $matches->latest();
        }
        return $matches;
    }

    public function checkOwnerParticipantId($ParticipantId, $userId)
    {
        return Participant::where([
            'id'               => $ParticipantId,
            'participant_type' => morphName(\App\Models\User::class),
            'participant_id'   => $userId,
        ])->exists();
    }

    public function getMatch(Competition $competition, $match_id, $participantId = null)
    {
        if (isValidUuid($match_id)) { //Is Match in matchTable for Elli
            $match = $competition->matches()->firstWhere(['id' => $match_id]);
        } else {
            $match_id = (int) $match_id;
            $match    = $this->ListOfAllMatches($competition->type, $competition->id)
                             ->firstWhere(['id' => $match_id]);
        }

        if (is_null($match)) {
            abort(404);
        }

        if (!$match->hasUserParticipation($this->user->id)) {
            throw new Exception('شما مجوز انجام این فعالیت رو ندارید ');
        }
        return $match;
    }


}
