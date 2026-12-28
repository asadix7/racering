<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\Finance\TeamWalletWithdrawal;
use App\Support\AsyncFormResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class TeamFinanceController extends Controller
{
    private function actor(Request $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && !$actor->inactive && !$actor->isFullyBlocked() && $actor->isSuperAdmin(),403);
        Gate::forUser($actor)->authorize('manageSettings',Team::class);
        return $actor;
    }

    public function index(Request $request): Response
    {
        $this->actor($request);
        $teamId = $request->query('team','');
        $status = $request->query('status','pending');
        abort_unless(is_string($teamId) && ($teamId === '' || preg_match('/\A[0-9A-HJKMNP-TV-Z]{26}\z/iD',$teamId))
            && in_array($status,['all','pending','approved','rejected','settled'],true),404);
        $team = $teamId === '' ? null : Team::query()->where('public_id',$teamId)->firstOrFail();
        $wallets = DB::table('team_wallets')->when($team,fn ($q)=>$q->where('team_id',$team->id));
        $balances = (clone $wallets)->selectRaw('COALESCE(SUM(available),0) as available, COALESCE(SUM(reserved),0) as reserved')->first();
        $ledger = DB::table('team_wallet_entries as e')->join('teams as t','t.id','=','e.team_id')
            ->join('users as u','u.id','=','e.actor_id')->when($team,fn ($q)=>$q->where('e.team_id',$team->id));
        $entries = (clone $ledger)->orderByDesc('e.id')->paginate(20,[
            'e.id','t.name as team_name','t.public_id','u.username','e.kind','e.amount','e.available_after','e.reserved_after','e.reference','e.created_at',
        ],'ledger_page')->withQueryString();

        // Status is derived from the latest immutable resolution event, never from request input.
        $resolution = DB::table('team_membership_events as r')->select('r.event')
            ->whereColumn('r.team_id','w.team_id')->whereIn('r.event',['wallet_withdraw_approved','wallet_withdraw_rejected','wallet_withdraw_settled'])
            ->whereRaw("CAST(JSON_UNQUOTE(JSON_EXTRACT(r.details, '$.request_id')) AS UNSIGNED) = w.id")
            ->orderByDesc('r.id')->limit(1);
        $base = DB::table('team_membership_events as w')->join('teams as t','t.id','=','w.team_id')
            ->join('users as o','o.id','=','w.user_id')->join('users as a','a.id','=','w.actor_id')
            ->where('w.event','wallet_withdraw_requested')->when($team,fn ($q)=>$q->where('w.team_id',$team->id))
            ->select(['w.id','w.created_at','t.name as team_name','t.public_id','t.lifecycle_status','o.username as owner','a.username as requester'])
            ->selectRaw("JSON_UNQUOTE(JSON_EXTRACT(w.details, '$.amount')) as amount")
            ->selectSub($resolution,'resolution');
        $queue = DB::query()->fromSub($base,'requests');
        $counts = (clone $queue)->selectRaw('resolution, COUNT(*) as total')->groupBy('resolution')->get()
            ->mapWithKeys(fn ($row)=>[str_replace('wallet_withdraw_','',$row->resolution ?? 'pending')=>(int) $row->total])->all();
        if ($status === 'pending') {
            $queue->whereNull('resolution');
        } elseif ($status !== 'all') {
            $queue->where('resolution','wallet_withdraw_'.$status);
        }
        $withdrawals = $queue->orderByDesc('id')->paginate(15,['*'],'withdrawals_page')->withQueryString();
        $ids = $withdrawals->getCollection()->pluck('id')->all();
        $events = $ids === [] ? collect() : DB::table('team_membership_events as e')->join('users as u','u.id','=','e.actor_id')
            ->whereIn('e.event',['wallet_withdraw_approved','wallet_withdraw_rejected','wallet_withdraw_settled'])
            ->whereIn(DB::raw("CAST(JSON_UNQUOTE(JSON_EXTRACT(e.details, '$.request_id')) AS UNSIGNED)"),$ids)
            ->orderBy('e.id')->get(['e.event','e.created_at','u.username',DB::raw("JSON_UNQUOTE(JSON_EXTRACT(e.details, '$.request_id')) as request_id")])
            ->groupBy('request_id');
        return response()->view('modern.teams.admin.finance',compact('team','teamId','status','balances','entries','counts','withdrawals','events'))
            ->header('Cache-Control','private, no-store')->header('Vary','X-Async-Fragment')
            ->header('X-Async-Fragment',$request->header('X-Async-Fragment') === '1' ? '1' : '0');
    }

    public function resolve(Request $request,int $requestId,TeamWalletWithdrawal $service): RedirectResponse|JsonResponse
    {
        $actor = $this->actor($request);
        $data = $request->validate([
            'operation'=>['required','in:approve,reject,settle'],
            'consent'=>['accepted'],
            'bank_reference'=>['required_if:operation,settle','nullable','regex:/\A[A-Za-z0-9_-]{6,80}\z/D'],
        ]);
        $withdrawal = DB::table('team_membership_events')->where('event','wallet_withdraw_requested')->find($requestId,['team_id']);
        abort_unless(is_object($withdrawal),404);
        $team = Team::findOrFail($withdrawal->team_id);
        match ($data['operation']) {
            'approve'=>$service->approve($actor,$team,$requestId),
            'reject'=>$service->reject($actor,$team,$requestId),
            'settle'=>$service->settle($actor,$team,$requestId,$data['bank_reference']),
        };
        return AsyncFormResponse::success($request,redirect()->route('admin.teams.finance',['team'=>$team->public_id,'status'=>'all'])
            ->with('team_notice','عملیات برداشت با موفقیت ثبت شد.'));
    }
}
