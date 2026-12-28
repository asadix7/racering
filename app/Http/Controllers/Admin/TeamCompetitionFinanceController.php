<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CompetitionStatus;
use App\Http\Controllers\Controller;
use App\Models\Competition\Competition;
use App\Models\Team;
use App\Models\User;
use App\Services\Competition\TeamCompetitionSettlement;
use App\Support\AsyncFormResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class TeamCompetitionFinanceController extends Controller
{
    private function actor(Request $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && !$actor->inactive && !$actor->isFullyBlocked() && $actor->isSuperAdmin(),403);
        Gate::forUser($actor)->authorize('manageSettings',Team::class);
        return $actor;
    }

    private function query()
    {
        return Competition::query()->where('is_team',1)->where('is_fake',0);
    }

    private function policies(): array
    {
        $bps = config('teams.competition_revenue_platform_bps');
        return ['return'=>(bool) config('teams.competition_full_return_settlement'),
            'revenue'=>is_int($bps) && $bps >= 0 && $bps <= 10000,'bps'=>$bps];
    }

    public function index(Request $request): Response
    {
        $this->actor($request);
        $teamId = $request->query('team','');
        $status = $request->query('status','all');
        abort_unless(is_string($teamId) && ($teamId === '' || preg_match('/\A[0-9A-HJKMNP-TV-Z]{26}\z/iD',$teamId))
            && in_array($status,['all','open','finished','settled','canceled'],true),404);
        $team = $teamId === '' ? null : Team::query()->where('public_id',$teamId)->firstOrFail();
        $query = $this->query();
        if ($team) {
            $query->whereIn('id',DB::table('participants')->where('participant_type',$team->getMorphClass())->where('participant_id',$team->id)->select('competition_id'));
        }
        if ($status === 'open') $query->whereIn('status',[1,2,3]);
        if ($status === 'finished') $query->where('status',CompetitionStatus::FINISHED);
        if ($status === 'canceled') $query->where('status',CompetitionStatus::CANCELED);
        if ($status === 'settled') $query->whereIn('id',DB::table('team_competition_settlements')->whereNotNull('completed_at')->select('competition_id'));
        $competitions = $query->orderByDesc('id')->paginate(20)->withQueryString();
        $ids = $competitions->getCollection()->pluck('id');
        $funds = DB::table('team_competition_award_funds')->whereIn('competition_id',$ids)->get(['competition_id','amount','status'])->keyBy('competition_id');
        $settlements = DB::table('team_competition_settlements')->whereIn('competition_id',$ids)->get(['competition_id','amount','policy','completed_at'])->keyBy('competition_id');
        $payments = DB::table('team_competition_payments as p')->join('participants as a','a.id','=','p.participant_id')
            ->whereIn('a.competition_id',$ids)->groupBy('a.competition_id')
            ->selectRaw('a.competition_id, COUNT(*) as total, SUM(p.amount) as amount, SUM(CASE WHEN p.status IN (\'held\',\'withdrawn\') THEN 1 ELSE 0 END) as unresolved')
            ->get()->keyBy('competition_id');
        return $this->page($request,'modern.teams.admin.competitions',compact('team','teamId','status','competitions','funds','settlements','payments'));
    }

    public function show(Request $request,int $competitionId): Response
    {
        $this->actor($request);
        $competition = $this->query()->findOrFail($competitionId);
        $payments = DB::table('team_competition_payments as p')->join('participants as a','a.id','=','p.participant_id')
            ->leftJoin('teams as t',function ($join) {
                $join->on('t.id','=','a.participant_id')->where('a.participant_type',(new Team())->getMorphClass());
            })->where('a.competition_id',$competition->id)->orderBy('p.id')
            ->paginate(20,['t.name as team_name','t.public_id','p.amount','p.refunded_amount','p.cancellation_refunded_amount','p.settlement_amount','p.status','p.source_kind','p.updated_at'],'payments_page')->withQueryString();
        $fund = DB::table('team_competition_award_funds')->where('competition_id',$competition->id)->first(['amount','status','updated_at']);
        $settlement = DB::table('team_competition_settlements as s')->join('users as u','u.id','=','s.actor_id')
            ->where('s.competition_id',$competition->id)->first(['s.policy','s.reason','s.amount','s.organizer_amount','s.platform_amount','s.platform_bps','s.completed_at','u.username']);
        $distribution = DB::table('team_competition_award_distributions as d')->join('users as u','u.id','=','d.actor_id')
            ->where('d.competition_id',$competition->id)->first(['d.amount','d.created_at','u.username']);
        $cancellation = DB::table('team_competition_cancellations as c')->join('users as u','u.id','=','c.actor_id')
            ->where('c.competition_id',$competition->id)->first(['c.reason','c.created_at','u.username']);
        $policies = $this->policies();
        $ready = (int) $competition->status === CompetitionStatus::FINISHED && $competition->end_at
            && (int) $competition->entry_price > 0 && !$settlement && $payments->total() > 0
            && !$competition->orders()->exists() && !DB::table('frozen_assets')->where('competition_id',$competition->id)->exists();
        return $this->page($request,'modern.teams.admin.competition-finance',compact('competition','payments','fund','settlement','distribution','cancellation','policies','ready'));
    }

    public function settle(Request $request,int $competitionId,TeamCompetitionSettlement $service): RedirectResponse|JsonResponse
    {
        $actor = $this->actor($request);
        $data = $request->validate(['operation'=>['required','in:return,revenue'],'reason'=>['required','string','max:2000'],'consent'=>['accepted']]);
        $competition = $this->query()->findOrFail($competitionId);
        abort_unless($this->policies()[$data['operation']],403);
        if ($data['operation'] === 'return') {
            $service->returnToOrigin($actor,$competition,$data['reason']);
        } else {
            $service->distributeRevenue($actor,$competition,$data['reason']);
        }
        return AsyncFormResponse::success($request,redirect()->route('admin.teams.competitions.show',$competition->id)
            ->with('team_notice','تسویه مسابقه ثبت شد.'));
    }

    private function page(Request $request,string $view,array $data): Response
    {
        return response()->view($view,$data)->header('Cache-Control','private, no-store')->header('Vary','X-Async-Fragment')
            ->header('X-Async-Fragment',$request->header('X-Async-Fragment') === '1' ? '1' : '0');
    }
}
