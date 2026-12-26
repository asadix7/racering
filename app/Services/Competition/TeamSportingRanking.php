<?php

namespace App\Services\Competition;

use App\Models\Competition\Competition;
use App\Models\Competition\Elimination\Matches;
use App\Models\Competition\Grouping\GroupMatch;
use App\Models\Competition\Leauge\LeagueMatch;
use App\Models\User;
use App\UniversalRanking\GameConfig;
use App\UniversalRanking\GameMatch;
use App\UniversalRanking\MatchMode;
use App\UniversalRanking\Participant;
use App\UniversalRanking\UniversalRankingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Independent game-specific ladders; no writes to legacy individual ratings or wallets. */
final class TeamSportingRanking
{
    public function record(Competition $competition, Matches|GroupMatch|LeagueMatch $match, User $actor): void
    {
        if (DB::transactionLevel() === 0 || !$competition->is_team || !$match->end_at
            || (int) $match->competition_id !== (int) $competition->id
            || (int) $match->getRawOriginal('status') !== \App\Enums\MatchStatus::FINISHED->value) {
            throw new \LogicException('A finalized team result transaction is required.');
        }

        $kind = TeamMatchService::kind($match);
        $rows = DB::table('team_match_appearances as a')
            ->join('team_competition_roster_revisions as r', 'r.id', '=', 'a.roster_revision_id')
            ->join('participants as p', 'p.id', '=', 'r.participant_id')
            ->where('a.match_kind', $kind)->where('a.match_id', (string) $match->id)
            ->where('p.competition_id', $competition->id)
            ->get(['p.id as participant_id', 'p.participant_id as team_id', 'p.participant_type', 'a.player_ids']);
        if ($rows->count() !== 2) {
            $this->fail();
        }
        $host = $rows->firstWhere('participant_id', $match->host_id);
        $guest = $rows->firstWhere('participant_id', $match->guest_id);
        if (!$host || !$guest || $host->participant_type !== morphName(\App\Models\Team::class)
            || $guest->participant_type !== morphName(\App\Models\Team::class)
            || (int) $host->team_id === (int) $guest->team_id) {
            $this->fail();
        }
        $a = json_decode($host->player_ids, true, 512, JSON_THROW_ON_ERROR);
        $b = json_decode($guest->player_ids, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($a) || !is_array($b) || !$a || count($a) !== count($b)
            || count(array_unique(array_merge($a, $b))) !== count($a) + count($b)
            || count(array_filter(array_merge($a, $b), fn ($id) => is_int($id) && $id > 0)) !== count($a) + count($b)) {
            $this->fail();
        }
        sort($a, SORT_NUMERIC);
        sort($b, SORT_NUMERIC);
        $hs = (int) $match->host_score;
        $gs = (int) $match->guest_score;
        if ($match->winner !== ($hs === $gs ? 'tie' : ($hs > $gs ? $match->host_id : $match->guest_id))) {
            $this->fail();
        }
        // Unique match identity rejects replay. The existing result transaction rolls back all writes on error.
        $resultId = DB::table('team_sporting_results')->insertGetId([
            'competition_id' => $competition->id, 'game_id' => $competition->game_id,
            'match_kind' => $kind, 'match_id' => (string) $match->id,
            'host_team_id' => $host->team_id, 'guest_team_id' => $guest->team_id,
            'actor_id' => $actor->id, 'host_score' => $hs, 'guest_score' => $gs,
            'host_players' => json_encode($a, JSON_THROW_ON_ERROR),
            'guest_players' => json_encode($b, JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);
        $pa = $hs > $gs ? 3 : ($hs === $gs ? 1 : 0);
        $pb = $gs > $hs ? 3 : ($hs === $gs ? 1 : 0);
        $this->apply((int) $competition->game_id, $resultId, 'team', [(int) $host->team_id], [(int) $guest->team_id], $pa, $pb, abs($hs - $gs));
        $this->apply((int) $competition->game_id, $resultId, 'player', $a, $b, $pa, $pb, abs($hs - $gs));
    }

    private function apply(int $gameId, int $resultId, string $kind, array $a, array $b, int $pa, int $pb, int $margin): void
    {
        $cfg = GameConfig::fromArray(config('universal_ranking', []));
        $ids = array_merge($a, $b);
        sort($ids, SORT_NUMERIC);
        $ratings = $games = $gains = $levels = $records = [];
        $participants = [];
        // Stable key order serializes concurrent rating updates, including first appearance.
        foreach ($ids as $id) {
            $key = $kind.':'.$id;
            DB::table('team_sporting_ratings')->insertOrIgnore([
                'game_id' => $gameId, 'subject_kind' => $kind, 'subject_id' => $id,
                'rating' => $cfg->levelInit['default'],
            ]);
            $row = DB::table('team_sporting_ratings')->where([
                'game_id' => $gameId, 'subject_kind' => $kind, 'subject_id' => $id,
            ])->lockForUpdate()->first();
            if (!$row) {
                $this->fail();
            }
            $records[$key] = $row;
            $ratings[$key] = (float) $row->rating;
            $games[$key] = (int) $row->played;
            $levels[$key] = 'default';
            $gains[$key] = (float) DB::table('team_sporting_rating_events as e')
                ->join('team_sporting_results as r', 'r.id', '=', 'e.result_id')
                ->where('e.rating_id', $row->id)->where('r.created_at', '>=', now()->startOfDay())
                ->whereColumn('e.rating_after', '>', 'e.rating_before')
                ->selectRaw('COALESCE(SUM(e.rating_after - e.rating_before), 0) as gain')->value('gain');
        }
        foreach ([[$a, 'A', $pa], [$b, 'B', $pb]] as [$side, $name, $points]) {
            foreach ($side as $id) {
                $participants[] = new Participant($kind.':'.$id, $name, $points);
            }
        }
        // Use the existing pure team-mode engine for both ladders; no prize multiplier or home advantage.
        $output = app(UniversalRankingService::class)->processMatch(
            new GameMatch(MatchMode::TEAM_VS_TEAM, $participants, $cfg, true, 0.0,
                ['pointsA' => $pa, 'pointsB' => $pb, 'mov' => $margin]),
            $ratings, $games, $gains, $levels
        );
        foreach ($participants as $participant) {
            $key = $participant->playerId;
            $row = $records[$key];
            $after = round($output['ratings'][$key], 4);
            if (!is_finite($after) || abs($after) >= 1_000_000_000) {
                $this->fail();
            }
            $points = $participant->points;
            DB::table('team_sporting_ratings')->where('id', $row->id)->update([
                'rating' => $after, 'played' => (int) $row->played + 1,
                'wins' => (int) $row->wins + (int) ($points === 3),
                'draws' => (int) $row->draws + (int) ($points === 1),
                'losses' => (int) $row->losses + (int) ($points === 0),
            ]);
            DB::table('team_sporting_rating_events')->insert([
                'result_id' => $resultId, 'rating_id' => $row->id,
                'rating_before' => $row->rating, 'rating_after' => $after, 'points' => $points,
            ]);
        }
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['ranking' => 'سوابق رتبه‌بندی مسابقه تیمی معتبر نیست.']);
    }
}
