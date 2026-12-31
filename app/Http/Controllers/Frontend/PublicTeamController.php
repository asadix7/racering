<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamUsernameService;
use App\Services\Team\Finance\TeamMembershipTariff;
use App\Services\Team\PublicMembershipTerms;
use App\Services\Team\PublicMemberPresentation;
use App\Services\Team\TeamFollowService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PublicTeamController extends Controller
{
    /** @return Builder<Team> */
    private function visible(): Builder
    {
        abort_unless(config('teams.public_enabled'), 404);

        return Team::query()->publiclyVisible();
    }

    public function index(Request $request, TeamUsernameService $usernames): Response
    {
        $data = $this->directoryData($request, $usernames);
        $pageFragment = $request->header('X-Public-Page') === '1';
        $isFragment = !$pageFragment && $request->header('X-Async-Fragment') === '1';
        $view = $isFragment ? 'modern.teams.public.partials.results' : 'modern.teams.public.index';
        $visitor = $request->user();
        $data['recommendations'] = !$isFragment && $visitor instanceof User && config('teams.dashboard_enabled')
            && $data['search'] === '' && $data['game'] === '' && $data['teams']->currentPage() === 1
            && $data['filters']['games'] === [] && !array_filter(array_diff_key($data['filters'], ['games'=>true]))
            ? app(\App\Services\Team\TeamRecommendations::class)->read($visitor, 3) : collect();
        $response = response()->view($view, $data)->header('Cache-Control', 'private, no-store')->header('Vary', 'X-Async-Fragment, X-Public-Page');
        if ($pageFragment) $response->header('X-Public-Page', '1');
        if ($isFragment) {
            $response->header('X-Async-Fragment', '1');
        }

        return $response;
    }

    /** @return array{teams: \Illuminate\Contracts\Pagination\LengthAwarePaginator, games: \Illuminate\Database\Eloquent\Collection<int, Game>, search: string, game: string, annualFees: array, followStates: array, canFollow: bool, followGuest: bool, memberCounts: \Illuminate\Support\Collection, publicFacts: array, memberFacts: \Illuminate\Support\Collection, memberLimits: array} */
    private function directoryData(Request $request, TeamUsernameService $usernames): array
    {
        $query = $this->visible();
        $search = ($request->query('q') ?? '');
        $game = ($request->query('game') ?? '');
        abort_unless(is_string($search) && mb_strlen($search) <= 100 && is_string($game)
            && ($game === '' || preg_match('/^[1-9][0-9]{0,18}$/D', $game)), 404);
        $search = trim($search);
        if ($search !== '') {
            $pattern = '%'.addcslashes($search, '\\%_').'%';
            $query->where(function ($match) use ($pattern, $search) {
                $match->where('name', 'like', $pattern)->orWhere('username', 'like', $pattern);
                if (preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/iD', $search)) {
                    $match->orWhere('public_id', strtoupper($search));
                }
            });
        }
        if ($game !== '') {
            $query->where('game_id', $game);
        }
        $games = Game::query()->where('teams_enabled', true)->where('publish', 1)->orderBy('name')->get(['id', 'name', 'faName']);
        $directoryFilters = app(\App\Services\Team\PublicTeamDirectoryFilters::class);
        $filters = $directoryFilters->parse($request);
        $directoryFilters->apply($query, $filters, $games);
        $teams = $query->with('game:id,name,faName,gamePictures')->orderBy('name')->orderBy('id')
            ->select(['id', 'public_id', 'game_id', 'name', 'username', 'tagline', 'region', 'avatar_path', 'cover_path', 'membership_mode'])
            ->addSelect(['public_owner'=>DB::table('users')->whereColumn('users.id','teams.owner_id')
                ->whereNull('deleted_at')->where('inactive',0)->select('username')->limit(1)])
            ->paginate(24)->withQueryString();
        $usernames->ensureMany($teams->getCollection());

        $memberFacts = DB::table('team_memberships as m')->join('users as u', 'u.id', '=', 'm.user_id')
            ->whereIn('m.team_id', $teams->getCollection()->pluck('id'))->whereNull('u.deleted_at')->where('u.inactive', 0)
            ->groupBy('m.team_id')->selectRaw('m.team_id, count(*) as total, MAX(CASE WHEN m.captain_priority = 1 THEN u.username ELSE NULL END) as captain')->get()->keyBy('team_id');
        $memberCounts = $memberFacts->pluck('total','team_id');
        $memberLimits = app(\App\Services\Team\TeamSettings::class)->publicMemberLimits($teams->getCollection()->pluck('game')->filter());
        $annualFees = app(TeamMembershipTariff::class)->publicAmounts($teams->getCollection());
        $publicFacts = app(\App\Services\Competition\PublicTeamSportingRead::class)->directoryFacts($teams->getCollection());

        $visitor = $request->user();
        $followGuest = $visitor === null;
        $canFollow = $visitor instanceof User && Gate::forUser($visitor)->allows('accessDashboard', Team::class);
        $followStates = app(TeamFollowService::class)->states($teams->getCollection(), $canFollow ? $visitor : null);

        return compact('filters', 'teams', 'games', 'search', 'game', 'annualFees', 'followStates', 'canFollow', 'followGuest', 'memberCounts', 'publicFacts', 'memberFacts', 'memberLimits');
    }

    public function show(Request $request, string $publicId, TeamUsernameService $usernames): Response|RedirectResponse
    {
        $query = $this->visible();
        $isUlid = (bool) preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/iD', $publicId);
        $isUsername = (bool) preg_match('/\A[a-z0-9][a-z0-9_-]{1,28}[a-z0-9]\z/D', $publicId);
        abort_unless($isUlid || $isUsername, 404);

        if ($isUlid) {
            $team = $query->where('public_id', $publicId)->first(['id', 'public_id', 'username']);
            if (!$team instanceof Team) {
                abort(404);
            }

            return $this->redirectToCurrent($usernames->ensure($team));
        }

        $team = (clone $query)->with('game:id,name,faName,team_membership_conditions,gamePictures')->where('username', $publicId)
            ->first(['id', 'public_id', 'game_id', 'owner_id', 'name', 'username', 'description', 'tagline', 'region', 'avatar_path', 'cover_path', 'membership_mode', 'membership_conditions', 'lifecycle_status']);

        if (!$team instanceof Team) {
            // A historical username resolves through the permanent registry,
            // then redirects directly to the current name (never to another old name).
            $registered = DB::table('team_usernames')->where('username', $publicId)->first(['team_id']);
            if ($registered === null) {
                abort(404);
            }
            $historicalTeam = $query->where('id', $registered->team_id)->first(['id', 'username']);
            if (!$historicalTeam instanceof Team) {
                abort(404);
            }
            $current = $usernames->ensure($historicalTeam);
            if ($current === $publicId) {
                abort(404);
            }

            return $this->redirectToCurrent($current);
        }

        // Fragment pagination retains the exact public projection and visibility query.
        $tabs = ['overview', 'membership-terms', 'members', 'posts', 'honors', 'history', 'competitions'];
        $activeTab = $request->query('tab', 'overview');
        abort_unless(is_string($activeTab) && in_array($activeTab, $tabs, true), 404);
        $section = null;
        if ($request->header('X-Public-Page') !== '1' && $request->header('X-Async-Fragment') === '1') {
            $section = $request->query('section');
            abort_unless(is_string($section) && in_array($section, [...$tabs, 'header', 'snapshot'], true), 404);
        }

        $sportingRead = app(\App\Services\Competition\PublicTeamSportingRead::class);
        // Keep the old all-section snapshot contract for existing clients. New clients
        // explicitly ask for the active tab only; normal loads render just that tab.
        $legacySnapshot = $section === 'snapshot' && !$request->has('tab');
        $panel = in_array($section, $tabs, true) ? $section : $activeTab;
        $includePanel = $section !== 'header';
        if (in_array($section,['honors','history','competitions'],true)) {
            $data = match ($section) {
                'honors' => ['publicHonors'=>$sportingRead->honors($team)],
                'history' => ['publicHistory'=>$sportingRead->history($team)],
                'competitions' => ['publicCompetitions'=>$sportingRead->competitions($team)],
            };
            return response()->view('modern.teams.public.partials.'.$section,['team'=>$team]+$data)
                ->header('X-Async-Fragment','1')->header('Cache-Control','private, no-store')->header('Vary','X-Async-Fragment');
        }

        // No contact, raw audit, wallet or transfer data in the public view.
        $memberQuery = DB::table('team_memberships as m')->join('users as u', 'u.id', '=', 'm.user_id')
            ->where('m.team_id', $team->id)->whereNull('u.deleted_at')->where('u.inactive', 0);
        $members = $includePanel && ($legacySnapshot || $panel === 'members')
            ? (clone $memberQuery)->orderBy('m.id')->paginate(30, ['u.username', 'u.displayName', 'u.profile_visibility', 'u.type', 'm.user_id', 'm.captain_priority'], 'members_page')->withQueryString() : null;
        if ($members !== null) {
            $viewer = $request->user();
            $members = app(PublicMemberPresentation::class)->enrich($members, $team, $viewer instanceof User ? $viewer : null);
        }
        $memberCount = $members?->total() ?? $memberQuery->count();
        $owner = DB::table('users')->where('id', $team->owner_id)->whereNull('deleted_at')->where('inactive', 0)->value('username');

        $posts = $includePanel && ($legacySnapshot || $panel === 'posts') ? DB::table('team_posts')->where('team_id', $team->id)->whereNull('removed_at')
            ->orderByDesc('id')->paginate(20, ['body', 'created_at'], 'posts_page')->withQueryString() : null;

        if (in_array($section, ['posts', 'members'], true)) {
            return response()->view('modern.teams.public.partials.'.$section, compact('team', 'posts', 'members'))
                ->header('X-Async-Fragment', '1')
                ->header('Cache-Control', 'private, no-store');
        }

        // Only the signed-in visitor's own unexpired request; never expose other requests.
        $membershipState = null;
        $membershipKind = null;
        $membershipConsent = null;
        $requiresTransfer = false;
        $visitor = $request->user();
        if ($visitor instanceof User && config('teams.dashboard_enabled') && Gate::forUser($visitor)->allows('accessDashboard', Team::class)) {
            if (Gate::forUser($visitor)->allows('viewDashboard', $team)) {
                $membershipState = 'member';
            } else {
                $pending = DB::table('team_membership_requests')->where('team_id', $team->id)
                    ->where('user_id', $visitor->id)->whereIn('status', ['pending', 'transfer_ready'])
                    ->where('expires_at', '>', now())->orderByDesc('id')->first(['id', 'kind', 'status']);
                $membershipKind = $pending?->kind;
                $membershipConsent = $pending?->status === 'transfer_ready' ? (int) $pending->id : null;
                $membershipState = $pending
                    ? ($pending->status === 'transfer_ready' ? 'transfer_ready' : ($pending->kind === 'invite' ? 'invited' : 'pending'))
                    : 'eligible';
                if ($membershipState === 'eligible' && $team->membership_mode === 'open') {
                    $requiresTransfer = DB::table('team_memberships')->where('user_id', $visitor->id)
                        ->where('game_id', $team->game_id)->where('team_id', '<>', $team->id)->exists();
                }
            }
        }

        $quote = app(TeamMembershipTariff::class)->quote($team);
        $annualFee = $quote['amount'];
        // Payment consent is only rendered for the eligible signed-in visitor.
        $paymentQuote = $membershipState === 'eligible' && $team->membership_mode === 'open' && !$requiresTransfer && $annualFee > 0
            ? $quote : null;
        $walletBalance = $paymentQuote !== null && $visitor instanceof User ? max(0, (int) $visitor->wallet) : null;
        $publicTerms = app(PublicMembershipTerms::class)->forTeam($team);
        $followGuest = $visitor === null;
        $canFollow = $visitor instanceof User && Gate::forUser($visitor)->allows('accessDashboard', Team::class);
        $followState = app(TeamFollowService::class)->states([$team], $canFollow ? $visitor : null)[$team->id];
        $sporting = app(\App\Services\Competition\PublicTeamSportingRead::class)->summary($team);
        $publicTrend = $includePanel && ($legacySnapshot || $panel === 'overview') ? $sportingRead->trend($team) : null;
        $publicHonors = $includePanel && ($legacySnapshot || $panel === 'honors') ? $sportingRead->honors($team) : null;
        $publicHistory = $includePanel && ($legacySnapshot || $panel === 'history') ? $sportingRead->history($team) : null;
        $publicCompetitions = $includePanel && $panel === 'competitions' ? $sportingRead->competitions($team) : null;
        $data = compact('publicHonors', 'publicHistory', 'publicCompetitions', 'publicTrend', 'sporting', 'team', 'members', 'memberCount', 'activeTab', 'legacySnapshot', 'owner', 'posts', 'membershipState', 'membershipKind', 'membershipConsent', 'annualFee', 'publicTerms', 'requiresTransfer', 'paymentQuote', 'walletBalance', 'followState', 'canFollow', 'followGuest');
        if (in_array($section, ['overview', 'membership-terms', 'header', 'snapshot'], true)) {
            return response()->view('modern.teams.public.partials.'.$section, $data)
                ->header('X-Async-Fragment', '1')
                ->header('Cache-Control', 'private, no-store');
        }

        return response()->view('modern.teams.public.show', $data)
            ->header('Cache-Control', 'private, no-store')->header('Vary','X-Async-Fragment, X-Public-Page')
            ->header('X-Public-Page',$request->header('X-Public-Page') === '1' ? '1' : '0');
    }

    private function redirectToCurrent(string $username): RedirectResponse
    {
        return redirect()->route('teams.public.show', $username, 301)
            ->header('Cache-Control', 'no-store, private')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }
}
