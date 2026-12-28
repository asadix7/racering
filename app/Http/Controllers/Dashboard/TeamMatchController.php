<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\CompetitionAdminPermission;
use App\Enums\UserRestrictionType;
use App\Http\Controllers\Controller;
use App\Models\Competition\Elimination\Matches;
use App\Models\Competition\Grouping\GroupMatch;
use App\Models\Competition\Leauge\LeagueMatch;
use App\Models\User;
use App\Services\Competition\TeamMatchProposals;
use App\Services\Competition\TeamMatchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class TeamMatchController extends Controller
{
    private function context(Request $request, string $kind, string $id): array
    {
        abort_unless(config('teams.dashboard_enabled'), 404);
        $actor = $request->user();
        abort_unless($actor instanceof User && !$actor->inactive && !$actor->isFullyBlocked()
            && !$actor->hasActiveRestriction(UserRestrictionType::COMPETITION_BLOCK), 403);
        $model = match ($kind) {
            'elimination' => Matches::class,
            'group' => GroupMatch::class,
            'league' => LeagueMatch::class,
            default => abort(404),
        };
        abort_unless($kind === 'elimination' ? \Illuminate\Support\Str::isUuid($id) : ctype_digit($id), 404);
        $match = $model::query()->findOrFail($id);
        $competition = $match->competition()->firstOrFail();
        abort_unless($competition->is_team && $competition->isVisible() && !$competition->is_fake
            && $match->host && $match->guest && $match->host->isTeam() && $match->guest->isTeam()
            && (int) $match->host->competition_id === (int) $competition->id
            && (int) $match->guest->competition_id === (int) $competition->id, 404);
        $service = app(TeamMatchProposals::class);
        $sides = DB::transaction(fn () => collect([$match->host, $match->guest])
            ->filter(fn ($side) => $service->mayRepresent($actor, $competition, $side))->values());
        $manager = (int) $actor->id === (int) $competition->user_id
            || (bool) $competition->competitionAdmins()->active()->where('user_id', $actor->id)->first()?->has(CompetitionAdminPermission::SET_RESULT->value);
        abort_unless($manager || $sides->count() === 1, 403);
        return [$actor, $match, $competition, $sides, $manager];
    }

    public function show(Request $request, string $kind, string $id)
    {
        [$actor, $match, $competition, $sides, $manager] = $this->context($request, $kind, $id);
        $proposal = DB::table('team_match_result_proposals')->where('match_kind', $kind)->where('match_id', $id)->first();
        $payload = $proposal ? json_decode($proposal->payload, true, 512, JSON_THROW_ON_ERROR) : null;
        $rosters = [];
        foreach ([$match->host, $match->guest] as $side) {
            $row = DB::table('team_competition_roster_revisions')->where('participant_id', $side->id)->orderByDesc('revision')->first();
            $ids = $row ? array_merge(json_decode($row->starters, true), json_decode($row->reserves, true)) : [];
            $rosters[$side->id] = User::query()->whereIn('id', $ids)->orderBy('username')->get(['id', 'username']);
        }
        $canAnswer = $proposal && $proposal->status === 'pending' && $sides->count() === 1
            && $sides->first()->id !== $proposal->proposer_participant_id && (int) $proposal->actor_id !== (int) $actor->id;
        return response()->view('modern.teams.match-operations', compact('kind', 'id', 'match', 'competition',
            'sides', 'manager', 'proposal', 'payload', 'rosters', 'canAnswer'))->header('Cache-Control', 'private, no-store')
            ->header('Vary', 'X-Async-Fragment')
            ->header('X-Async-Fragment', $request->header('X-Async-Fragment') === '1' ? '1' : '0');
    }

    public function update(Request $request, string $kind, string $id)
    {
        [$actor, $match, $competition, $sides, $manager] = $this->context($request, $kind, $id);
        $action = $request->validate(['operation' => ['required', 'in:propose,accept,reject,settle']])['operation'];
        if (in_array($action, ['propose', 'settle'], true)) {
            $data = $request->validate([
                'host_score' => ['required', 'integer', 'between:0,255'],
                'guest_score' => ['required', 'integer', 'between:0,255'],
                'host_players' => ['required', 'array', 'list', 'max:65535'],
                'guest_players' => ['required', 'array', 'list', 'max:65535'],
                'host_players.*' => ['required', 'integer', 'min:1', 'distinct'],
                'guest_players.*' => ['required', 'integer', 'min:1', 'distinct'],
            ]);
            $args = [(int) $data['host_score'], (int) $data['guest_score'],
                array_map('intval', $data['host_players']), array_map('intval', $data['guest_players'])];
            if ($action === 'settle') {
                abort_unless($manager, 403);
                app(TeamMatchService::class)->settle($actor, $match, ...$args);
            } else {
                abort_unless($sides->count() === 1, 403);
                app(TeamMatchProposals::class)->propose($actor, $match, $sides->first(), ...$args);
            }
        } else {
            abort_unless($sides->count() === 1, 403);
            $data = $request->validate(['proposal_id' => ['required', 'integer', 'min:1'],
                'reason' => [$action === 'reject' ? 'required' : 'nullable', 'string', 'max:2000']]);
            if ($action === 'accept') {
                app(TeamMatchService::class)->acceptProposal($actor, $match, (int) $data['proposal_id']);
            } else {
                app(TeamMatchProposals::class)->reject($actor, $match, (int) $data['proposal_id'], $data['reason']);
            }
        }
        return \App\Support\AsyncFormResponse::success($request, redirect()->route('dashboard.teams.match-operations.show', ['kind'=>$kind,'id'=>$id,'theme'=>$request->input('theme') === 'dark' ? 'dark' : 'light'])
            ->with('team_notice', 'عملیات با موفقیت ثبت شد.'));
    }
}
