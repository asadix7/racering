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
use Illuminate\Support\Facades\DB;
use App\Models\Participant;
use App\Enums\UserRestrictionType;
use App\Services\Team\Finance\TeamMembershipValidity;
use App\Services\Team\TeamMembershipConditions;
use Illuminate\Validation\ValidationException;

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

    /** Distinguish missing teams from existing but unauthorized/inactive teams. */
    public function availability(User $actor, Competition $competition): array
    {
        $related = Team::query()->where('game_id', $competition->game_id)
            ->where(fn ($query) => $query->where('owner_id', $actor->id)
                ->orWhereHas('members', fn ($members) => $members->where('users.id', $actor->id)));
        $hasTeam = (clone $related)->exists();
        $active = (clone $related)->publiclyVisible()->exists();

        return [
            'hasTeam' => $hasTeam,
            'reason' => !$hasTeam ? 'در این بازی هنوز تیمی ندارید.'
                : (!$active ? 'تیم شما در این بازی فعال یا قابل ثبت‌نام نیست.'
                    : 'برای ثبت‌نام باید مالک یا کاپیتان دارای مجوز ثبت‌نام مسابقه باشید.'),
            'canCreate' => !$hasTeam && Gate::forUser($actor)->allows('create', Team::class),
        ];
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

    /** Caller must authorize access to the selected team or organizer roster. */
    public function eligibleMembers(Team $team): Collection
    {
        $game = $team->game()->firstOrFail();
        return $team->members()->where('users.inactive',0)->orderBy('users.username')->get()
            ->filter(function (User $member) use ($game,$team): bool {
                if ($member->isFullyBlocked() || $member->hasActiveRestriction(UserRestrictionType::COMPETITION_BLOCK)
                    || !app(TeamMembershipValidity::class)->permits($team,(int) $member->id)) {
                    return false;
                }
                try {
                    app(TeamMembershipConditions::class)->assertEligible($member,$game,$team);
                    return true;
                } catch (ValidationException) {
                    return false;
                }
            })->values();
    }

    /** Only selected authorized team; never expose other teams' players or wallet balances. */
    public function details(User $actor, Competition $competition, Team $team, ?Participant $participant): array
    {
        $members = $this->eligibleMembers($team);
        $canSpend = config('teams.competition_team_funding') && Gate::forUser($actor)->allows('hasCaptainCapability',[$team,TeamCaptainPermission::SpendCompetitionWallet]);
        $payment = $participant ? DB::table('team_competition_payments')->where('participant_id',$participant->id)->first() : null;
        $revision = $participant ? DB::table('team_competition_roster_revisions')->where('participant_id',$participant->id)->orderByDesc('revision')->first() : null;
        $intent = DB::table('team_competition_gateway_intents')->where('actor_id',$actor->id)->where('competition_id',$competition->id)
            ->where('team_id',$team->id)->whereIn('status',['quoted','pending'])->where('expires_at','>',now())->latest('created_at')->first();
        $open = $competition->isVisible() && !$competition->is_fake && (int) $competition->status === CompetitionStatus::SIGNING_UP
            && !$competition->end_at && $competition->start_at && Carbon::parse($competition->start_at)->isFuture()
            && $competition->registration_deadline && Carbon::parse($competition->registration_deadline)->isFuture()
            && !$actor->hasActiveRestriction(UserRestrictionType::COMPETITION_BLOCK);
        return ['members'=>$members,'canSpend'=>$canSpend,'personal'=>(int) $actor->wallet,
            'teamBalance'=>$canSpend ? (int) DB::table('team_wallets')->where('team_id',$team->id)->value('available') : null,
            'payment'=>$payment,'revision'=>$revision,'starters'=>$revision ? json_decode($revision->starters,true,512,JSON_THROW_ON_ERROR) : [],
            'reserves'=>$revision ? json_decode($revision->reserves,true,512,JSON_THROW_ON_ERROR) : [],
            'intent'=>$intent,'canEdit'=>$open && $participant && (int) $participant->getRawOriginal('status') === 1
                && ((int) $competition->entry_price === 0 ? !$payment : $payment && $payment->status === 'held'),
            'refund'=>$payment ? intdiv((int) $payment->amount * (int) $payment->refund_percentage,100) : 0];
    }
}
