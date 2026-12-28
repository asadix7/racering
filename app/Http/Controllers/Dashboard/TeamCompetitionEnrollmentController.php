<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\TeamCaptainPermission;
use App\Enums\UserRestrictionType;
use App\Http\Controllers\Controller;
use App\Models\Competition\Competition;
use App\Models\Team;
use App\Models\User;
use App\Services\Competition\TeamEnrollmentView;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

final class TeamCompetitionEnrollmentController extends Controller
{
    public function show(Request $request, int $competitionId, TeamEnrollmentView $enrollment): Response
    {
        abort_unless(config('teams.dashboard_enabled'), 404);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        Gate::forUser($actor)->authorize('accessDashboard', Team::class);
        $competition = Competition::query()->visible()->where('is_team', 1)->findOrFail($competitionId);
        abort_unless($competition->canViewPrivateCompetition($actor), 404);

        $teams = $enrollment->teams($actor, $competition);
        $selected = $request->query('team');
        abort_unless($selected === null || (is_string($selected) && preg_match('/\\A[0-9A-HJKMNP-TV-Z]{26}\\z/iD', $selected)), 404);
        $team = $selected === null ? null : $teams->firstWhere('public_id', $selected);
        abort_unless($selected === null || $team instanceof Team, 404);
        $registrations = $competition->participants()->where('participant_type', (new Team())->getMorphClass())
            ->whereIn('participant_id', $teams->modelKeys())->get()->keyBy('participant_id');
        $reason = $enrollment->closedReason($competition);
        if ($actor->hasActiveRestriction(UserRestrictionType::COMPETITION_BLOCK)) {
            $reason = 'حساب شما مجاز به ثبت‌نام در مسابقات نیست.';
        }
        $title = 'ثبت‌نام تیمی';
        return response()->view('modern.teams.competitions.registration', compact('competition', 'teams', 'team', 'registrations', 'reason', 'title'))
            ->header('Cache-Control', 'private, no-store')->header('Vary', 'X-Async-Fragment')
            ->header('X-Async-Fragment', $request->header('X-Async-Fragment') === '1' ? '1' : '0');
    }
}
