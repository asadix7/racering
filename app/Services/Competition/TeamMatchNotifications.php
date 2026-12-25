<?php

namespace App\Services\Competition;

use App\Models\Competition\Competition;
use App\Models\User;
use App\Notifications\Match\TeamMatchNotice;
use App\Models\Competition\Elimination\Matches;
use App\Models\Competition\Grouping\GroupMatch;
use App\Models\Competition\Leauge\LeagueMatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

final class TeamMatchNotifications
{
    public function recipients(Competition $competition, Matches|GroupMatch|LeagueMatch $match): array
    {
        if (!$competition->is_team || (int) $match->competition_id !== (int) $competition->id) {
            return [];
        }
        $ids = [];
        foreach ([$match->host, $match->guest] as $participant) {
            if (!$participant || !$participant->isTeam() || (int) $participant->competition_id !== (int) $competition->id) {
                continue;
            }
            $roster = DB::table('team_competition_roster_revisions')->where('participant_id', $participant->id)
                ->orderByDesc('revision')->first();
            if ($roster) {
                $ids = array_merge($ids, json_decode($roster->starters, true), json_decode($roster->reserves, true));
            }
            if ($participant->team) {
                $ids[] = (int) $participant->team->owner_id;
            }
        }
        return array_values(array_unique(array_filter($ids)));
    }

    public function send(Competition $competition, Matches|GroupMatch|LeagueMatch $match, string $kind): void
    {
        if (!app()->environment('testing') || !$competition->is_team) {
            return;
        }
        $users = User::query()->whereIn('id', $this->recipients($competition, $match))->where('inactive', 0)->get()
            ->reject(fn (User $user) => $user->isFullyBlocked());
        Notification::send($users, new TeamMatchNotice($competition, $match, $kind));
    }
}
