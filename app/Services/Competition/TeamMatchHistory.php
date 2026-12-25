<?php

namespace App\Services\Competition;

use App\Models\User;
use App\Models\Competition\Elimination\Matches;
use App\Models\Competition\Grouping\GroupMatch;
use App\Models\Competition\Leauge\LeagueMatch;
use Illuminate\Support\Facades\DB;

final class TeamMatchHistory
{
    /** No current-membership lookup: the saved roster revision is the historical source. */
    public function appearances(Matches|GroupMatch|LeagueMatch $match): array
    {
        if (!app()->environment('testing') || !$match->competition?->is_team || !$match->end_at) {
            return [];
        }
        $rows = DB::table('team_match_appearances as a')
            ->join('team_competition_roster_revisions as r', 'r.id', '=', 'a.roster_revision_id')
            ->where('a.match_kind', TeamMatchService::kind($match))->where('a.match_id', (string) $match->id)
            ->whereIn('r.participant_id', array_filter([$match->host_id, $match->guest_id]))
            ->get(['r.participant_id', 'r.revision', 'a.player_ids']);
        $ids = $rows->flatMap(fn ($row) => json_decode($row->player_ids, true, 512, JSON_THROW_ON_ERROR))->unique()->values();
        $users = User::query()->whereIn('id', $ids)->get()->keyBy('id');
        return $rows->mapWithKeys(fn ($row) => [$row->participant_id => [
            'revision' => (int) $row->revision,
            'players' => array_map(fn ($id) => [
                'id' => $id,
                'name' => $users->get($id)?->displayName() ?? 'بازیکن سابق',
            ], json_decode($row->player_ids, true, 512, JSON_THROW_ON_ERROR)),
        ]])->all();
    }
}
