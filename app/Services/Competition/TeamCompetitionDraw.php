<?php

namespace App\Services\Competition;

use App\Competition\CompetitionStrategyFactory as Types;
use App\Enums\CompetitionAdminPermission;
use App\Enums\CompetitionStatus;
use App\Enums\UserRestrictionType;
use App\Models\Competition\Competition;
use App\Models\Competition\Leauge\LeagueWeek;
use App\Models\User;
use App\Services\WinnerRulesManager;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Initial team draw, and non-destructive. */
final class TeamCompetitionDraw
{
    public function draw(User $actor, Competition $competition): void
    {
        if (!$actor->exists || !$competition->exists) {
            throw new AuthorizationException();
        }
        DB::transaction(function () use ($actor, $competition): void {
            $game = app(TeamCompetitionObligations::class)->lockGame(\App\Models\Game::findOrFail($competition->game_id));
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $competition = Competition::query()->lockForUpdate()->findOrFail($competition->id);
            $delegate = $competition->competitionAdmins()->active()->where('user_id', $actor->id)->lockForUpdate()->first();
            if ($actor->inactive || $actor->isFullyBlocked() || $actor->hasActiveRestriction(UserRestrictionType::COMPETITION_BLOCK)
                || ((int) $actor->id !== (int) $competition->user_id && !$delegate?->hasPermission(CompetitionAdminPermission::DRAW->value))) {
                throw new AuthorizationException();
            }
            if ((int) $competition->game_id !== (int) $game->id || !$competition->is_team || !$competition->isVisible() || $competition->is_fake
                || (int) $competition->status !== CompetitionStatus::SIGNING_UP || $competition->end_at
                || !$competition->registration_deadline || Carbon::parse($competition->registration_deadline)->isFuture()
                || !$competition->start_at || !Carbon::parse($competition->start_at)->isFuture()
                || !preg_match('/\A(?:0|[1-9][0-9]{0,12})\z/', (string) $competition->entry_price)
                || $competition->orders()->exists()
                || DB::table('frozen_assets')->where('competition_id', $competition->id)->exists()
                || $competition->CompetitionEliminationMatches()->exists()
                || $competition->CompetitionGroups()->exists() || $competition->CompetitionGroupMatches()->exists()
                || $competition->CompetitionLeagueMatches()->exists()
                || LeagueWeek::where('competition_id', $competition->id)->exists()) {
                $this->fail('قرعه‌کشی اولیه قابل اجرا نیست.');
            }
            app(TeamCompetitionAwardFunding::class)->assertFunded($competition);
            $participants = $competition->participants()->where('status','!=',\App\Enums\ParticipantStatus::CANCELED)->orderBy('id')->lockForUpdate()->get();
            if ($participants->count() < 2 || $participants->count() > (int) $competition->capacity
                || $participants->pluck('participant_id')->unique()->count() !== $participants->count()
                || $participants->contains(fn ($p) => !$p->isTeam() || !$p->team?->isActive()
                    || (int) $p->team->game_id !== (int) $competition->game_id || (int) $p->getRawOriginal('status') !== 1)) {
                $this->fail('شرکت‌کنندگان معتبر نیستند.');
            }
            $seen = [];
            foreach ($participants as $participant) {
                app(TeamCompetitionPayment::class)->assertHeld($competition, $participant);
                $roster = DB::table('team_competition_roster_revisions')->where('participant_id', $participant->id)
                    ->orderByDesc('revision')->lockForUpdate()->first();
                if (!$roster) {
                    $this->fail('ترکیب رسمی تیم ثبت نشده است.');
                }
                $starters = json_decode($roster->starters, true, 512, JSON_THROW_ON_ERROR);
                $reserves = json_decode($roster->reserves, true, 512, JSON_THROW_ON_ERROR);
                $ids = array_merge($starters, $reserves);
                if (count($starters) !== (int) $competition->team_starter_count
                    || count($reserves) > (int) $competition->team_reserve_count
                    || count(array_unique($ids)) !== count($ids) || array_intersect($seen, $ids)) {
                    $this->fail('ترکیب رسمی تیم‌ها معتبر نیست.');
                }
                app(TeamCompetitionObligations::class)->assertOfficial($participant, $roster);
                $seen = array_merge($seen, $ids);
            }

            $ids = $participants->pluck('id')->shuffle()->values()->all();
            switch ((int) $competition->type) {
                case Types::ELIMINATION_TYPE_NUMBER:
                    event(new \App\Events\CreateEliminationMatches($ids, $competition));
                    break;
                case Types::GROUP_TYPE_NUMBER:
                    $this->groups($competition, $ids);
                    break;
                case Types::LEAGUE_TYPE_NUMBER:
                    $this->league($competition, $ids);
                    break;
                default:
                    $this->fail('نوع مسابقه معتبر نیست.');
            }
        }, 3);
    }

    private function groups(Competition $competition, array $ids): void
    {
        $data = app(WinnerRulesManager::class)->getGroupCompetitionData($competition);
        $size = (int) data_get($data, 'count_of_each_group_members');
        $count = (int) data_get($data, 'count_of_group');
        $qualify = (int) data_get($data, 'count_of_each_group_goNext');
        if ((string) $competition->step !== Types::StartGroupingMatchesStep || $size < 2 || $count < 1
            || $size * $count !== count($ids) || $qualify < 1 || $qualify > $size || $qualify * $count < 2) {
            $this->fail('ظرفیت و تنظیمات گروه‌ها سازگار نیستند.');
        }
        foreach (array_chunk($ids, $size) as $index => $members) {
            $group = $competition->CompetitionGroups()->create(['group_name' => (string) ($index + 1)]);
            foreach ($members as $id) {
                $group->participants()->attach($id, ['user_id' => null]);
            }
            for ($i = 0; $i < count($members); $i++) {
                for ($j = $i + 1; $j < count($members); $j++) {
                    $group->matches()->create(['competition_id' => $competition->id, 'host_id' => $members[$i], 'guest_id' => $members[$j]]);
                }
            }
        }
    }

    private function league(Competition $competition, array $ids): void
    {
        // Circle method: one match per team per week, odd teams receive a bye.
        if (count($ids) % 2) {
            $ids[] = null;
        }
        $rounds = count($ids) - 1;
        $first = [];
        for ($round = 0; $round < $rounds; $round++) {
            for ($i = 0; $i < count($ids) / 2; $i++) {
                $a = $ids[$i]; $b = $ids[count($ids) - 1 - $i];
                if ($a && $b) {
                    $first[$round][] = [$a, $b];
                }
            }
            $last = array_pop($ids);
            array_splice($ids, 1, 0, [$last]);
        }
        // Preserve the existing league home/away schedule.
        foreach ([false, true] as $return) {
            foreach ($first as $round => $pairs) {
                $week = LeagueWeek::create(['competition_id' => $competition->id, 'week' => $round + 1 + ($return ? $rounds : 0)]);
                foreach ($pairs as [$a, $b]) {
                    $week->league_matches()->create(['competition_id' => $competition->id,
                        'host_id' => $return ? $b : $a, 'guest_id' => $return ? $a : $b]);
                }
            }
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['competition' => $message]);
    }
}
