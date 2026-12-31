<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\TeamCaptainPermission;
use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\Country;
use App\Models\Province;
use Illuminate\Validation\ValidationException;
use App\Models\User;
use App\Services\Team\TeamMembershipDeparture;
use App\Services\Team\TeamMembershipService;
use App\Services\Team\TeamMembershipConditions;
use App\Services\Team\TeamService;
use App\Services\Team\Finance\TeamMembershipTariff;
use App\Services\Team\TeamSettings;
use Illuminate\Http\RedirectResponse;
use App\Support\AsyncFormResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TeamMembershipController extends Controller
{
    private function actor(Request $request): User
    {
        abort_unless(config('teams.dashboard_enabled'), 404);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        Gate::authorize('accessDashboard', Team::class);

        return $actor;
    }

    private function team(string $publicId): Team
    {
        return Team::query()->where('public_id', $publicId)->firstOrFail();
    }

    public function index(Request $request): Response
    {
        $actor = $this->actor($request);
        $filterService = app(\App\Services\Team\DashboardTeamFilters::class);
        $dashboardFilters = $filterService->parse($request);
        $membershipSection = $request->query('section', 'personal');
        abort_unless(in_array($membershipSection, ['personal', 'management'], true), 404);
        $team = null;
        $canManage = false;
        $isMember = false;
        $lastMember = false;
        $hasOtherMembers = false;
        $members = collect();
        $rosterTotal = 0;
        $selected = $request->query('team');
        if ($selected !== null && $selected !== '') {
            abort_unless(is_string($selected), 404);
            $team = $this->team($selected);
            Gate::authorize('viewDashboard', $team);
            $canManage = Gate::allows('hasCaptainCapability', [$team, TeamCaptainPermission::ManageMembership]);
            $isMember = $team->members()->where('users.id', $actor->id)->exists();
            // Use the same raw membership rows as the locked departure guard, not a paginated roster.
            $hasOtherMembers = DB::table('team_memberships')->where('team_id', $team->id)
                ->where('user_id', '!=', $actor->id)->exists();
            $lastMember = $isMember && !$hasOtherMembers;
            if ($canManage) {
                $rosterTotal = $team->members()->count();
                $members = $filterService->roster($team->members()->getQuery(), $dashboardFilters, $team)->paginate(30, ['users.id', 'users.username'], 'members_page')->withQueryString();
            }
        }
        // Scope candidates to owned teams or current captain memberships, then
        // use the same policy as the write action for the final permission check.
        $manageableTeams = Team::query()->where('lifecycle_status', 'active')
            ->where(function ($query) use ($actor) {
                $query->where('owner_id', $actor->id)->orWhereIn('id', DB::table('team_memberships')
                    ->where('user_id', $actor->id)->whereBetween('captain_priority', [1, 3])->select('team_id'));
            })->orderBy('name')->orderBy('id')->get()
            ->filter(fn (Team $candidate) => Gate::allows('hasCaptainCapability', [$candidate, TeamCaptainPermission::ManageMembership]));
        if ($membershipSection === 'management' && !$team) {
            abort_unless($manageableTeams->isNotEmpty(), 403);
        }
        $incoming = DB::table('team_membership_requests as r')
            ->join('users as u', 'u.id', '=', 'r.user_id')
            ->join('teams as t', 't.id', '=', 'r.team_id')
            ->whereIn('r.team_id', $manageableTeams->modelKeys())->where('r.kind', 'request')
            ->where('r.status', 'pending')->where('r.expires_at', '>', now())
            ->whereNull('u.deleted_at');
        $incomingCount = (clone $incoming)->count();
        if ($team) {
            $incoming->where('r.team_id', $team->id);
        }
        $requests = $incoming->orderBy('r.id')->select('r.id', 'r.team_id', 'u.username', 't.name as team_name', 't.public_id as team_public_id')
            ->paginate(20, ['*'], 'requests_page')->withQueryString();

        $invitations = DB::table('team_membership_requests as r')->join('teams as t', 't.id', '=', 'r.team_id')
            ->where('r.user_id', $actor->id)->where('r.kind', 'invite')
            ->where('r.status', 'pending')->where('r.expires_at', '>', now())
            ->where('t.lifecycle_status', 'active')->orderBy('r.id')
            ->select('r.id', 'r.team_id', 't.name', 't.public_id as team_public_id')->paginate(20, ['*'], 'invitations_page')->withQueryString();
        $consents = DB::table('team_membership_requests as r')->join('teams as t', 't.id', '=', 'r.team_id')
            ->where('r.user_id', $actor->id)->where('r.kind', 'invite')->where('r.status', 'transfer_ready')
            ->where('r.expires_at', '>', now())->where('t.lifecycle_status', 'active')
            ->orderBy('r.id')->select('r.id', 't.name')->paginate(20, ['*'], 'consents_page')->withQueryString();

        $conditions = [];
        $countries = collect();
        $provinces = collect();
        $levels = [];
        $levelsUnavailable = false;
        $tariff = null;
        $tariffLimits = null;
        if ($team && Gate::allows('update', $team)) {
            $game = $team->game()->first();
            if ($game && $game->teams_enabled && $game->publish) {
                $tariff = app(TeamMembershipTariff::class)->quote($team);
                $settings = app(TeamSettings::class)->forGame($game);
                $tariffLimits = ['min'=>$settings['annual_fee_min'], 'max'=>$settings['annual_fee_max']];
            }
            $conditionService = app(TeamMembershipConditions::class);
            $conditions = $conditionService->decode($team->membership_conditions);
            $countries = Country::query()->orderBy('name')->get(['id', 'name']);
            $provinces = Province::query()->orderBy('name')->get(['id', 'name', 'country_id']);
            try {
                $levels = $conditionService->levelChoices();
            } catch (ValidationException $exception) {
                $levelsUnavailable = true;
            }
        }
        $creationOffers = DB::table('team_creation_offers as o')
            ->join('users as u', 'u.id', '=', 'o.owner_id')->join('games as g', 'g.id', '=', 'o.game_id')
            ->where('o.member_id', $actor->id)->where('o.status', 'pending')->where('o.expires_at', '>', now())
            ->whereNull('u.deleted_at')->orderBy('o.id')
            ->select('o.id', 'o.attributes', 'u.username', 'g.name as game_name')
            ->paginate(20, ['*'], 'offers_page')->withQueryString();
        $outgoing = DB::table('team_membership_requests as r')->join('teams as t', 't.id', '=', 'r.team_id')
            ->where('r.user_id', $actor->id)->where('r.kind', 'request')
            ->orderByDesc('r.id')->select('r.id', 'r.team_id', 't.public_id as team_public_id', 't.name', 'r.status', 'r.expires_at', 'r.created_at')
            ->paginate(20, ['*'], 'outgoing_page')->withQueryString();
        $visibleRows = $requests->getCollection()->concat($invitations->getCollection())->concat($outgoing->getCollection());
        $paymentTeams = Team::query()->whereIn('id', $visibleRows->pluck('team_id')->unique())
            ->where('lifecycle_status', 'active')->whereHas('game', fn ($q) => $q->where('teams_enabled', true)->where('publish', 1))
            ->get(['id','public_id','game_id','membership_mode']);
        $paymentQuotes = [];
        foreach ($paymentTeams as $paymentTeam) {
            $paymentQuotes[$paymentTeam->id] = app(TeamMembershipTariff::class)->quote($paymentTeam);
        }
        $approvedRequests = DB::table('team_membership_events')->where('event','payment_approved')
            ->whereIn('request_id', $requests->getCollection()->pluck('id')->merge($outgoing->getCollection()->pluck('id')))
            ->pluck('request_id')->map(fn ($id) => (int) $id)->all();
        $sameGameMemberships = DB::table('team_memberships')->where('user_id',$actor->id)->pluck('team_id','game_id');
        $paymentBlocked = [];
        foreach ($paymentTeams as $paymentTeam) {
            $paymentBlocked[$paymentTeam->id] = $sameGameMemberships->has($paymentTeam->game_id);
        }
        $walletBalance = max(0, (int) $actor->wallet);
        $refundPeriods = collect();
        if ($team && Gate::allows('update', $team)) {
            $refundPeriods = DB::table('team_membership_periods as p')
                ->join('users as u','u.id','=','p.user_id')
                ->where('p.team_id',$team->id)
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('team_memberships as m')->whereColumn('m.id','p.membership_id'))
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('team_wallet_entries as e')
                    ->whereColumn('e.team_id','p.team_id')->whereRaw("e.operation_key = CONCAT('membership-refund:', p.id)"))
                ->orderByDesc('p.id')->paginate(15,['p.id','p.amount','p.starts_at','p.ends_at','u.username'],'refund_page')->withQueryString();
        }
        $renewal = $team && $isMember ? app(\App\Services\Team\Finance\MembershipRenewalView::class)->forMember($team, $actor) : null;
        $hasPendingTransfer = DB::table('team_membership_transfers')->where('user_id', $actor->id)
            ->where('status', 'pending')->where('expires_at', '>', now())->exists();

        $history = !$team && $membershipSection === 'personal' ? app(\App\Services\Team\Finance\MembershipHistoryView::class)->personal($actor) : null;

        return response()->view('modern.teams.membership', compact('rosterTotal', 'dashboardFilters', 'actor', 'membershipSection', 'team', 'canManage', 'isMember', 'lastMember', 'hasOtherMembers', 'members', 'requests', 'manageableTeams', 'incomingCount', 'invitations', 'consents', 'conditions', 'creationOffers', 'outgoing', 'hasPendingTransfer', 'countries', 'provinces', 'levels', 'levelsUnavailable', 'tariff', 'tariffLimits', 'paymentQuotes', 'approvedRequests', 'paymentBlocked', 'walletBalance', 'renewal', 'refundPeriods', 'history'))
            ->header('Cache-Control', 'private, no-store')
            ->header('Vary', 'X-Async-Fragment')
            ->header('X-Async-Fragment', $request->header('X-Async-Fragment') === '1' ? '1' : '0');
    }

    public function invite(Request $request, TeamMembershipService $service): RedirectResponse|JsonResponse
    {
        $actor = $this->actor($request);
        $data = $request->validate(['team' => ['required', 'string', 'size:26'], 'username' => ['required', 'string', 'max:255']]);
        $team = $this->team($data['team']);
        Gate::authorize('hasCaptainCapability', [$team, TeamCaptainPermission::ManageMembership]);
        $username = trim($data['username']);
        $member = User::query()->where('username', $username)->first();
        if (!$member) {
            throw ValidationException::withMessages([
                'username' => 'کاربری با این نام کاربری یافت نشد.',
            ]);
        }
        try {
            $service->invite($actor, $member, $team);
        } catch (ValidationException $exception) {
            // Invitation eligibility belongs to the selected recipient, not a second generic error.
            $errors = $exception->errors();
            if (isset($errors['membership'])) {
                $errors['username'] = array_merge($errors['username'] ?? [], $errors['membership']);
                unset($errors['membership']);
            }
            throw ValidationException::withMessages($errors);
        }

        return AsyncFormResponse::success($request, redirect()->route('dashboard.teams.membership.index', ['team' => $team->public_id])
            ->with('team_notice', 'دعوت ثبت شد و در بخش دعوت‌های دریافتی کاربر نمایش داده می‌شود.'));
    }

    public function resolve(Request $request, TeamMembershipService $service): RedirectResponse|JsonResponse
    {
        $actor = $this->actor($request);
        $data = $request->validate(['request_id' => ['required', 'integer', 'min:1'], 'accept' => ['required', 'boolean'], 'selected_team' => ['nullable', 'string', 'size:26'], 'management' => ['sometimes', 'boolean']]);
        $row = DB::table('team_membership_requests')->where('id', $data['request_id'])->first();
        abort_unless($row instanceof \stdClass, 404);
        $team = Team::query()->findOrFail($row->team_id);
        if ($row->kind === 'invite') {
            abort_unless((int) $row->user_id === (int) $actor->id, 404);
        } else {
            Gate::authorize('hasCaptainCapability', [$team, TeamCaptainPermission::ManageMembership]);
        }
        $selectedTeam = $data['selected_team'] ?? null;
        if ($selectedTeam !== null) {
            Gate::authorize('viewDashboard', $this->team($selectedTeam));
        }
        $service->resolve($actor, (int) $data['request_id'], (bool) $data['accept']);

        return AsyncFormResponse::success($request, redirect()->route('dashboard.teams.membership.index', $selectedTeam === null ? (($data['management'] ?? false) && $row->kind === 'request' ? ['section' => 'management'] : []) : ['team' => $selectedTeam]));
    }

    public function leave(Request $request, TeamMembershipDeparture $service): RedirectResponse|JsonResponse
    {
        $actor = $this->actor($request);
        $data = $request->validate(['team' => ['required', 'string', 'size:26']]);
        $team = $this->team($data['team']);
        abort_unless($team->members()->where('users.id', $actor->id)->exists(), 404);
        $service->leave($actor, $team);

        return AsyncFormResponse::success($request, redirect()->route('dashboard.teams.index'));
    }

    public function kick(Request $request, TeamMembershipDeparture $service): RedirectResponse|JsonResponse
    {
        $actor = $this->actor($request);
        $data = $request->validate(['team' => ['required', 'string', 'size:26'], 'member_id' => ['required', 'integer', 'min:1']]);
        $team = $this->team($data['team']);
        Gate::authorize('hasCaptainCapability', [$team, TeamCaptainPermission::ManageMembership]);
        $member = $team->members()->where('users.id', $data['member_id'])->firstOrFail();
        $service->kick($actor, $member, $team);

        return AsyncFormResponse::success($request, redirect()->route('dashboard.teams.membership.index', ['team' => $team->public_id]));
    }

    public function configure(Request $request, TeamMembershipService $service): RedirectResponse|JsonResponse
    {
        $actor = $this->actor($request);
        $data = $request->validate([
            'team' => ['required', 'string', 'size:26'],
            'mode' => ['required', 'in:open,approval,invite'],
            'conditions' => ['present', 'array:min_age,max_age,min_rank,max_rank,min_level,max_level,country_id,province_id,gender'],
            'conditions.*' => ['nullable', 'integer'],
        ]);
        $team = $this->team($data['team']);
        Gate::authorize('update', $team);
        $conditions = array_filter($data['conditions'], fn ($value) => $value !== null && $value !== '');
        $service->configure($actor, $team, $data['mode'], $conditions);

        return AsyncFormResponse::success($request, redirect()->route('dashboard.teams.membership.index', ['team' => $team->public_id]));
    }

    public function join(Request $request, TeamMembershipService $service): RedirectResponse|JsonResponse
    {
        $actor = $this->actor($request);
        $data = $request->validate(['team' => ['required', 'string', 'size:26'], 'from_public' => ['sometimes', 'boolean']]);
        $team = Team::query()->where('public_id', $data['team'])->where('lifecycle_status', 'active')
            ->whereIn('membership_mode', ['open', 'approval'])
            ->whereHas('game', fn ($q) => $q->where('teams_enabled', true)->where('publish', 1))->firstOrFail();
        if ($team->membership_mode === 'open') {
            $current = DB::table('team_memberships')->where('user_id', $actor->id)->where('game_id', $team->game_id)->value('team_id');
            if ($current !== null && (int) $current !== (int) $team->id) {
                if ($request->expectsJson() && ($data['from_public'] ?? false)) {
                    return response()->json([
                        'notice' => 'برای پیوستن به این تیم، انتقال عضویت فعلی ضروری است.',
                        'url' => route('dashboard.teams.transfer.index', ['target' => $team->public_id]),
                        'label' => 'ادامه انتقال عضویت',
                    ])->header('Cache-Control', 'private, no-store')
            ->header('Vary', 'X-Async-Fragment')
            ->header('X-Async-Fragment', $request->header('X-Async-Fragment') === '1' ? '1' : '0');
                }
                return AsyncFormResponse::success($request, redirect()->route('dashboard.teams.transfer.index', ['target' => $team->public_id]));
            }
            $service->join($actor, $team);
        } else {
            $service->request($actor, $team);
        }

        $notice = $team->membership_mode === 'open' ? 'عضویت شما ثبت شد.' : 'درخواست عضویت ارسال شد.';
        if ($request->expectsJson() && ($data['from_public'] ?? false) && config('teams.public_enabled')) {
            return response()->json([
                'notice' => $notice,
                'url' => $team->membership_mode === 'open'
                    ? route('dashboard.teams.index', ['team' => $team->public_id])
                    : route('dashboard.teams.membership.index').'#my-requests',
                'label' => $team->membership_mode === 'open' ? 'ورود به پنل تیم' : 'مشاهده وضعیت درخواست',
            ])->header('Cache-Control', 'private, no-store')
            ->header('Vary', 'X-Async-Fragment')
            ->header('X-Async-Fragment', $request->header('X-Async-Fragment') === '1' ? '1' : '0');
        }
        if (($data['from_public'] ?? false) && config('teams.public_enabled')) {
            return AsyncFormResponse::success($request, redirect()->route('teams.public.show', app(\App\Services\Team\TeamUsernameService::class)->ensure($team))
                ->with('team_notice', $notice));
        }

        if ($team->membership_mode === 'open') {
            return AsyncFormResponse::success($request, redirect()->route('dashboard.teams.index', ['team' => $team->public_id])->with('team_notice', $notice));
        }

        return AsyncFormResponse::success($request, redirect()->to(route('dashboard.teams.membership.index').'#my-requests')->with('team_notice', $notice));
    }

    public function resolveCreation(Request $request, TeamService $service): RedirectResponse|JsonResponse
    {
        $actor = $this->actor($request);
        $data = $request->validate(['offer_id' => ['required', 'integer', 'min:1'], 'accept' => ['required', 'boolean']]);
        abort_unless(DB::table('team_creation_offers')->where('id', $data['offer_id'])->where('member_id', $actor->id)->exists(), 404);
        $service->resolveCreation($actor, (int) $data['offer_id'], (bool) $data['accept']);

        return AsyncFormResponse::success($request, redirect()->route('dashboard.teams.membership.index'));
    }
}
