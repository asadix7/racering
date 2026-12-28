<?php

namespace App\Services\Competition;

use App\Enums\CompetitionStatus;
use App\Enums\TeamCaptainPermission;
use App\Models\Competition\Competition;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/** Read-only enrollment preparation. The transactional registration service remains authoritative. */
final class TeamEnrollmentView
{
    /** @return Collection<int, Team> */
    public function teams(User $actor, Competition $competition): Collection
    {
        return Team::query()->publiclyVisible()->where('game_id', $competition->game_id)
            ->where(fn ($query) => $query->where('owner_id', $actor->id)
                ->orWhereHas('members', fn ($members) => $members->where('users.id', $actor->id)
                    ->whereBetween('team_memberships.captain_priority', [1, 3])))
            ->withCount('members')->orderBy('name')->orderBy('id')->get()
            ->filter(fn (Team $team) => Gate::forUser($actor)->allows('hasCaptainCapability', [$team, TeamCaptainPermission::RegisterCompetition]))
            ->values();
    }

    public function closedReason(Competition $competition): ?string
    {
        if (!$competition->is_team || !$competition->isVisible() || $competition->is_fake
            || !$competition->gameRelation()->where('teams_enabled', 1)->where('publish', 1)->exists()) {
            return 'این مسابقه برای ثبت‌نام تیمی فعال نیست.';
        }
        if ((int) $competition->status !== CompetitionStatus::SIGNING_UP || $competition->end_at
            || !$competition->start_at || Carbon::parse($competition->start_at)->lte(now())
            || !$competition->registration_deadline || Carbon::parse($competition->registration_deadline)->lte(now())) {
            return 'مهلت ثبت‌نام پایان یافته یا هنوز آغاز نشده است.';
        }
        if ((int) $competition->team_starter_count < 1 || $competition->team_reserve_count === null
            || $competition->team_refund_percentage === null || (int) $competition->team_refund_percentage > 100
            || !preg_match('/\\A(?:0|[1-9][0-9]{0,12})\\z/', (string) $competition->entry_price)
            || $competition->retryChances() || $competition->restrictions()->exists() || $competition->bans()->exists()
            || $competition->participants()->where('participant_type', '!=', (new Team())->getMorphClass())->exists()) {
            return 'شرایط ثبت‌نام تیمی این مسابقه هنوز آماده نیست.';
        }
        return $competition->remainingCapacity() <= 0 ? 'ظرفیت مسابقه تکمیل شده است.' : null;
    }
}
