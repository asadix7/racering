<?php

namespace App\Services\Team;

use App\Enums\CompetitionStatus;
use App\Enums\MatchStatus;
use App\Jobs\DeliverTeamFollowerEvent;
use App\Models\Competition\Competition;
use App\Models\Competition\Elimination\Matches;
use App\Models\Competition\Grouping\GroupMatch;
use App\Models\Competition\Leauge\LeagueMatch;
use App\Models\Like;
use App\Models\Participant;
use App\Models\Team;
use App\Models\User;
use App\Notifications\Team\TeamFollowerNotice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Ramsey\Uuid\Uuid;

/** Resolve only committed public events; no roster, finance or private content in the inbox. */
final class TeamFollowerEvents
{
    public function enqueue(string $kind, string $source, ?int $actorId = null): void
    {
        if (!config('teams.public_enabled')) {
            return;
        }
        $occurredAt = now()->toDateTimeString();
        $dispatch = static fn () => rescue(fn () => DeliverTeamFollowerEvent::dispatch($kind, $source, $actorId, $occurredAt));
        if (DB::transactionLevel() > 0) {
            DB::afterCommit($dispatch);
        } else {
            $dispatch();
        }
    }

    public function deliver(string $kind, string $source, ?int $actorId, string $occurredAt): void
    {
        $event = $this->resolve($kind, $source);
        if ($event === null) {
            return;
        }
        $followers = Like::query()->where('likeable_type', (new Team())->getMorphClass())
            ->where('action', Like::FOLLOW)->whereIn('likeable_id', $event['teams'])
            ->whereNotNull('created_at')->where('created_at', '<=', $occurredAt)->select('user_id');
        User::query()->where('inactive', 0)->whereIn('id', $followers)->chunkById(100,
            function ($users) use ($kind, $source, $actorId, $occurredAt): void {
                foreach ($users as $candidate) {
                    if ((int) $candidate->id === $actorId) {
                        continue;
                    }
                    DB::transaction(function () use ($candidate, $kind, $source, $occurredAt): void {
                        // Serialize with the existing follow service's actor row lock.
                        $user = User::query()->lockForUpdate()->find($candidate->id);
                        if (!$user || !Gate::forUser($user)->allows('accessDashboard', Team::class)) {
                            return;
                        }
                        $event = $this->resolve($kind, $source);
                        if ($event === null || !$user->liked()->where('likeable_type', (new Team())->getMorphClass())
                            ->where('action', Like::FOLLOW)->whereIn('likeable_id', $event['teams'])
                            ->whereNotNull('created_at')->where('created_at', '<=', $occurredAt)->exists()) {
                            return;
                        }

                        // Deterministic UUID on the existing notifications primary key.
                        // A retry or following both sides of one match cannot produce a second inbox item.
                        $id = Uuid::uuid5(Uuid::NAMESPACE_URL, 'atorit:team-follower:'.$kind.':'.$source.':'.$user->id)->toString();
                        if (DB::table('notifications')->where('id', $id)->exists()) {
                            return;
                        }
                        $notice = new TeamFollowerNotice($event['title'], $event['text'], $kind, $event['url']);
                        $notice->id = $id;
                        $user->notifyNow($notice);
                    }, 3);
                }
            });
    }

    private function resolve(string $kind, string $source): ?array
    {
        if (!config('teams.public_enabled')) {
            return null;
        }
        if ($kind === 'post') {
            $post = DB::table('team_posts')->where('id', $source)->whereNull('removed_at')->first();
            $team = $post ? Team::query()->publiclyVisible()->find($post->team_id) : null;
            return $team ? ['teams'=>[$team->id], 'title'=>'پست جدید تیم',
                'text'=>'تیم '.e($team->name).' محتوای جدیدی منتشر کرد.',
                'url'=>route('teams.public.show', $team->public_id, false).'#posts'] : null;
        }

        $participantIds = null;
        $competitionId = null;
        if ($kind === 'registration') {
            $participant = Participant::query()->find($source);
            if (!$participant || !$participant->isTeam()) {
                return null;
            }
            $competitionId = $participant->competition_id;
            $participantIds = [$participant->id];
        } elseif ($kind === 'start') {
            $competitionId = $source;
        } elseif ($kind === 'result') {
            [$matchKind, $matchId] = array_pad(explode(':', $source, 2), 2, null);
            $model = match ($matchKind) {
                'elimination'=>Matches::class, 'group'=>GroupMatch::class, 'league'=>LeagueMatch::class,
                default=>null,
            };
            $match = $model && $matchId ? $model::query()->find($matchId) : null;
            if (!$match || !$match->end_at || (int) $match->getRawOriginal('status') !== MatchStatus::FINISHED->value) {
                return null;
            }
            $competitionId = $match->competition_id;
            $participantIds = array_values(array_filter([$match->host_id, $match->guest_id]));
            if (count($participantIds) !== 2) {
                return null;
            }
        } else {
            return null;
        }

        $competition = Competition::query()->visible()->where('is_team', 1)->where('is_public', 1)
            ->where('is_fake', 0)->whereNotIn('status', [CompetitionStatus::CANCELED, CompetitionStatus::DRAFT])->find($competitionId);
        if (!$competition || ($kind === 'start' && (int) $competition->status !== CompetitionStatus::IN_PROGRESS)) {
            return null;
        }
        $participants = $competition->participants()->where('participant_type', (new Team())->getMorphClass())
            ->whereIn('status', [1,2,3]);
        if ($participantIds !== null) {
            $participants->whereIn('id', $participantIds);
        }
        $teams = Team::query()->publiclyVisible()->where('game_id', $competition->game_id)
            ->whereIn('id', $participants->select('participant_id'))->get(['id','name']);
        if ($teams->isEmpty() || ($kind === 'result' && $teams->count() !== 2)) {
            return null;
        }
        [$title,$text] = match ($kind) {
            'registration'=>['ثبت‌نام تیم در مسابقه', 'تیم '.e($teams->first()->name).' در مسابقه '.e($competition->title).' ثبت‌نام کرد.'],
            'start'=>['شروع مسابقه تیمی', 'مسابقه '.e($competition->title).' آغاز شد.'],
            'result'=>['نتیجه نهایی بازی تیمی', 'نتیجه بازی '.e($teams->pluck('name')->implode(' — ')).' در '.e($competition->title).' ثبت شد.'],
        };
        return ['teams'=>$teams->pluck('id')->all(), 'title'=>$title, 'text'=>$text,
            'url'=>route('competitions.single', $competition->slug, false)];
    }
}
