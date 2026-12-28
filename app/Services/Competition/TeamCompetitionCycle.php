<?php

namespace App\Services\Competition;

use App\Competition\CompetitionStrategyFactory;
use App\Enums\CompetitionAdminPermission;
use App\Enums\CompetitionStatus;
use App\Enums\MatchStatus;
use App\Enums\UserRestrictionType;
use App\Models\Competition\Competition;
use App\Models\User;
use App\Services\WinnerRulesManager;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Sporting progression only; never invokes legacy financial finalization. */
final class TeamCompetitionCycle
{
    public function advance(User $actor, Competition $competition): array
    {
        if (!$actor->exists || !$competition->exists) {
            throw new AuthorizationException();
        }

        return DB::transaction(function () use ($actor, $competition): array {
            $game = app(TeamCompetitionObligations::class)->lockGame(\App\Models\Game::findOrFail($competition->game_id));
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $competition = Competition::query()->lockForUpdate()->findOrFail($competition->id);
            $delegate = $competition->competitionAdmins()->active()->where('user_id', $actor->id)->lockForUpdate()->first();
            if ($actor->inactive || $actor->isFullyBlocked()
                || $actor->hasActiveRestriction(UserRestrictionType::COMPETITION_BLOCK)
                || ((int) $actor->id !== (int) $competition->user_id
                    && !$delegate?->hasPermission(CompetitionAdminPermission::START_END->value))) {
                throw new AuthorizationException();
            }
            if ((int) $competition->game_id !== (int) $game->id || !$competition->is_team || !$competition->isVisible() || $competition->is_fake
                || !in_array((int) $competition->status, [CompetitionStatus::IN_PROGRESS, CompetitionStatus::BREAK_TIME], true)
                || $competition->end_at !== null || !$competition->registration_deadline
                || \Illuminate\Support\Carbon::parse($competition->registration_deadline)->isFuture()
                || !$competition->start_at || \Illuminate\Support\Carbon::parse($competition->start_at)->isFuture()
                || !preg_match('/\A(?:0|[1-9][0-9]{0,12})\z/', (string) $competition->entry_price)
                || $competition->orders()->exists()
                || DB::table('frozen_assets')->where('competition_id', $competition->id)->exists()) {
                $this->fail('چرخه ورزشی قابل اجرا نیست.');
            }

            app(TeamCompetitionAwardFunding::class)->assertFunded($competition);
            $participants = $competition->participants()->where('status','!=',\App\Enums\ParticipantStatus::CANCELED)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($participants->count() < 2 || $participants->contains(fn ($p) => !$p->isTeam()
                || !$p->team || (int) $p->team->game_id !== (int) $competition->game_id
                || !in_array((int) $p->getRawOriginal('status'), [1, 2, 3], true))
                || $participants->pluck('participant_id')->unique()->count() !== $participants->count()) {
                $this->fail('شرکت‌کنندگان تیمی معتبر نیستند.');
            }

            foreach ($participants as $participant) {
                app(TeamCompetitionPayment::class)->assertHeld($competition, $participant);
            }

            return match ($competition->WhatTypeOfMatchingIs()) {
                CompetitionStrategyFactory::GroupingMatches => $this->advanceGroups($competition, $participants),
                CompetitionStrategyFactory::LeagueMatches => $this->finishLeague($competition, $participants),
                CompetitionStrategyFactory::EliminationMatches => $this->advanceElimination($competition, $participants),
                default => $this->fail('نوع مسابقه پشتیبانی نمی‌شود.'),
            };
        }, 3);
    }

    private function completed(Competition $competition, Collection $matches, Collection $participants, bool $elimination = false): void
    {
        if ($matches->isEmpty()) {
            $this->fail('هنوز بازی ثبت نشده است.');
        }
        foreach ($matches as $match) {
            $sides = array_values(array_filter([$match->host_id, $match->guest_id]));
            if (!$match->end_at || (int) $match->getRawOriginal('status') !== MatchStatus::FINISHED->value
                || count($sides) !== count(array_unique($sides)) || !$sides
                || array_diff($sides, $participants->keys()->all())
                || (!$elimination && count($sides) !== 2)
                || (!in_array($match->winner, $sides, true) && !(!$elimination && $match->winner === 'tie'))) {
                $this->fail('تمام بازی‌ها باید نتیجه نهایی معتبر داشته باشند.');
            }
            $kind = TeamMatchService::kind($match);
            if (DB::table('team_match_result_proposals')->where('match_kind', $kind)->where('match_id', (string) $match->id)
                ->whereIn('status', ['pending', 'disputed'])->exists()) {
                $this->fail('اختلاف نتیجه باید تعیین تکلیف شود.');
            }
            if (count($sides) === 2) {
                $recorded = DB::table('team_match_appearances as a')
                    ->join('team_competition_roster_revisions as r', 'r.id', '=', 'a.roster_revision_id')
                    ->where('a.match_kind', $kind)->where('a.match_id', (string) $match->id)
                    ->pluck('r.participant_id')->all();
                if (count($recorded) !== 2 || array_diff($sides, $recorded)) {
                    $this->fail('سوابق ترکیب حاضر در بازی ناقص است.');
                }
            }
        }
    }

    private function advanceElimination(Competition $competition, Collection $participants): array
    {
        $matches = $competition->CompetitionEliminationMatches()->orderBy('step')->orderBy('created_at')->orderBy('id')->lockForUpdate()->get();
        $this->completed($competition, $matches, $participants, true);
        $round = $matches->where('step', $matches->max('step'))->values();
        $winners = $round->pluck('winner')->all();
        $roundSides = $round->flatMap(fn ($m) => array_filter([$m->host_id, $m->guest_id]));
        if ($roundSides->unique()->count() !== $roundSides->count()) {
            $this->fail('یک تیم در چند بازی مرحله حضور دارد.');
        }
        if (count($winners) !== count(array_unique($winners))) {
            $this->fail('براکت دارای تیم تکراری است.');
        }
        if ($round->count() === 1 && $competition->isEliminationFinalMatch($round->first())) {
            $final = $round->first();
            $loser = $final->winner === $final->host_id ? $final->guest_id : $final->host_id;
            if (!$loser) {
                $this->fail('فینال معتبر نیست.');
            }
            $placements = [$final->winner => 1, $loser => 2];
            $third = $matches->where('is_third_place', 1)->first();
            if ($third) {
                $placements[$third->winner] = 3;
                $placements[$third->winner === $third->host_id ? $third->guest_id : $third->host_id] = 4;
            }
            foreach ($placements as $id => $rank) {
                $participants->get($id)->forceFill(['placement' => $rank])->saveQuietly();
            }
            return $this->finish($competition);
        }
        if (count($winners) < 2 || count($winners) % 2 !== 0) {
            $this->fail('تعداد برندگان برای مرحله بعد معتبر نیست.');
        }

        $step = (int) $round->first()->step + 1;
        if (count($winners) === 2 && $competition->third_place) {
            $losers = $round->map(fn ($m) => $m->winner === $m->host_id ? $m->guest_id : $m->host_id)->filter()->values();
            if ($losers->count() === 2) {
                $competition->CompetitionEliminationMatches()->create([
                    'step' => $step++, 'host_id' => $losers[0], 'guest_id' => $losers[1], 'is_third_place' => 1,
                ]);
            }
        }
        $this->pair($competition, $winners, $step);
        return ['status' => 'advanced', 'step' => $step];
    }

    private function advanceGroups(Competition $competition, Collection $participants): array
    {
        $rules = app(WinnerRulesManager::class);
        $count = (int) data_get($rules->getGroupCompetitionData($competition), 'count_of_each_group_goNext');
        $priority = $rules->getWinnerPriorityRulesFromCompetition($competition);
        $groups = $competition->CompetitionGroups()->orderBy('id')->lockForUpdate()->get();
        $qualified = [];
        $seen = [];
        if ($count < 1 || $groups->isEmpty() || $competition->CompetitionEliminationMatches()->exists()) {
            $this->fail('تنظیمات مرحله گروهی معتبر نیست.');
        }
        foreach ($groups as $group) {
            $ids = $group->participants()->pluck('participants.id')->all();
            $matches = $group->matches()->orderBy('id')->lockForUpdate()->get();
            if (count($ids) < $count || array_intersect($ids, $seen) || array_diff($ids, $participants->keys()->all())
                || $matches->contains(fn ($m) => (int) $m->competition_id !== (int) $competition->id)) {
                $this->fail('ترکیب گروه‌ها معتبر نیست.');
            }
            $this->completed($competition, $matches, $participants->only($ids));
            $this->assertRoundRobin($matches, $ids);
            $ranked = $this->standings($matches, $ids, $priority);
            foreach ($ranked as $i => $id) {
                $group->participants()->updateExistingPivot($id, ['rank' => $i + 1, 'allow_to_go_next_step' => $i < $count]);
            }
            $qualified = array_merge($qualified, array_slice($ranked, 0, $count));
            $seen = array_merge($seen, $ids);
        }
        if (array_diff($participants->keys()->all(), $seen) || count($qualified) < 2) {
            $this->fail('تیم‌های صعودکننده معتبر نیستند.');
        }
        $competition->forceFill(['step' => CompetitionStrategyFactory::FinishGroupingMatchesStep])->saveQuietly();
        // Reuse the existing initial bracket builder, including bye allocation.
        event(new \App\Events\CreateEliminationMatches($qualified, $competition));
        return ['status' => 'advanced', 'step' => 1];
    }

    private function finishLeague(Competition $competition, Collection $participants): array
    {
        $matches = $competition->CompetitionLeagueMatches()->orderBy('id')->lockForUpdate()->get();
        $this->completed($competition, $matches, $participants);
        $weeks = \App\Models\Competition\Leauge\LeagueWeek::where('competition_id', $competition->id)->pluck('id');
        if ($weeks->isEmpty() || $matches->pluck('league_weeks_id')->unique()->sort()->values()->all() !== $weeks->sort()->values()->all()) {
            $this->fail('برنامه هفته‌های لیگ ناقص است.');
        }
        $this->assertRoundRobin($matches, $participants->keys()->all());
        $ranked = $this->standings($matches, $participants->keys()->all(),
            app(WinnerRulesManager::class)->getWinnerPriorityRulesFromCompetition($competition));
        foreach ($ranked as $i => $id) {
            $participants->get($id)->forceFill(['placement' => $i + 1])->saveQuietly();
        }
        return $this->finish($competition);
    }

    private function assertRoundRobin(Collection $matches, array $ids): void
    {
        $pairs = [];
        foreach ($matches as $match) {
            $pair = [$match->host_id, $match->guest_id];
            sort($pair);
            $key = implode(':', $pair);
            $pairs[$key] = ($pairs[$key] ?? 0) + 1;
        }
        $expected = intdiv(count($ids) * (count($ids) - 1), 2);
        if (count($pairs) !== $expected || count(array_unique(array_values($pairs))) !== 1) {
            $this->fail('برنامه بازی‌های دوره‌ای کامل و متوازن نیست.');
        }
    }

    private function standings(Collection $matches, array $ids, string $priority): array
    {
        $stats = array_fill_keys($ids, ['points' => 0, 'difference' => 0, 'head' => 0, 'played' => 0]);
        foreach ($matches as $match) {
            if (!is_numeric($match->host_score) || !is_numeric($match->guest_score)) {
                $this->fail('امتیاز بازی ثبت نشده است.');
            }
            $h = $match->host_id; $g = $match->guest_id;
            $diff = (int) $match->host_score - (int) $match->guest_score;
            if ($match->winner !== ($diff === 0 ? 'tie' : ($diff > 0 ? $h : $g))) {
                $this->fail('امتیاز و برنده بازی سازگار نیستند.');
            }
            $stats[$h]['played']++; $stats[$g]['played']++;
            $stats[$h]['difference'] += $diff; $stats[$g]['difference'] -= $diff;
            $stats[$h]['points'] += $diff > 0 ? 3 : ($diff === 0 ? 1 : 0);
            $stats[$g]['points'] += $diff < 0 ? 3 : ($diff === 0 ? 1 : 0);
        }
        if (collect($stats)->contains(fn ($s) => !$s['played'])) {
            $this->fail('همه تیم‌ها باید بازی داشته باشند.');
        }
        foreach ($matches as $match) {
            $h = $match->host_id; $g = $match->guest_id;
            if ($stats[$h]['points'] === $stats[$g]['points']) {
                $stats[$h]['head'] += $match->winner === $h ? 3 : ($match->winner === 'tie' ? 1 : 0);
                $stats[$g]['head'] += $match->winner === $g ? 3 : ($match->winner === 'tie' ? 1 : 0);
            }
        }
        $order = $priority === 'face_to_face_game' ? ['points', 'head', 'difference'] : ['points', 'difference', 'head'];
        usort($ids, function ($a, $b) use ($stats, $order) {
            foreach ($order as $key) {
                if ($stats[$a][$key] !== $stats[$b][$key]) {
                    return $stats[$b][$key] <=> $stats[$a][$key];
                }
            }
            return 0;
        });
        // Do not silently decide a sporting tie by UUID or database insertion order.
        for ($i = 1; $i < count($ids); $i++) {
            if (collect($order)->every(fn ($key) => $stats[$ids[$i - 1]][$key] === $stats[$ids[$i]][$key])) {
                $this->fail('تساوی کامل رتبه‌ها نیازمند تعیین تکلیف قوانین مسابقه است.');
            }
        }
        return $ids;
    }

    private function pair(Competition $competition, array $ids, int $step): void
    {
        $time = now();
        foreach (array_chunk($ids, 2) as $index => $pair) {
            $competition->CompetitionEliminationMatches()->create([
                'step' => $step, 'host_id' => $pair[0], 'guest_id' => $pair[1],
                'is_final' => count($ids) === 2, 'created_at' => $time->copy()->addSeconds($index),
            ]);
        }
    }

    private function finish(Competition $competition): array
    {
        $competition->forceFill(['status' => CompetitionStatus::FINISHED, 'end_at' => now()])->saveQuietly();
        app(TeamSportingHonors::class)->record($competition);
        $competitionId = $competition->id;
        DB::afterCommit(static function () use ($competitionId): void {
            rescue(static function () use ($competitionId): void {
                $competition = Competition::find($competitionId);
                if (!$competition) return;
                $ids = DB::table('team_sporting_honors')->where('competition_id',$competitionId)
                    ->where('subject_kind','team')->select('team_id');
                $refresh = app(\App\Services\Team\TeamRealtime::class);
                \App\Models\Team::query()->whereIn('id',$ids)->chunkById(100,static function ($teams) use ($competition,$refresh): void {
                    foreach ($teams as $team) {
                        $refresh->teamChanged($team);
                        if ($competition->is_public && $competition->isVisible() && !$competition->is_fake) $refresh->publicChanged($team);
                    }
                });
            });
        });
        // Sporting completion does not authorize distribution of retained fees.
        // Keep paid commitments intact until the financial settlement workflow exists.
        if ((string) $competition->entry_price === '0' && $competition->totalPrizesAmount() == 0) {
            app(TeamCompetitionObligations::class)->releaseFreeFinished($competition);
        }
        return ['status' => 'finished'];
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['competition' => $message]);
    }
}
