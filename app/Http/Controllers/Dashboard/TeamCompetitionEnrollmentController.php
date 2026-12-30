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
use Illuminate\Support\Facades\DB;
use App\Services\Competition\TeamCompetitionRegistration;
use App\Services\Competition\TeamCompetitionGateway;
use App\Services\Competition\TeamCompetitionPayment;
use App\Services\Competition\TeamCompetitionRoster;
use App\Support\AsyncFormResponse;
use Illuminate\Validation\ValidationException;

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
        $availability = $teams->isEmpty() ? $enrollment->availability($actor, $competition) : null;
        $registration = $team ? $registrations->get($team->id) : null;
        $details = $team ? $enrollment->details($actor, $competition, $team, $registration) : null;
        $title = 'ثبت‌نام تیمی';
        return response()->view('modern.teams.competitions.registration', compact('competition', 'teams', 'team', 'registrations', 'reason', 'title', 'registration', 'details', 'availability'))
            ->header('Cache-Control', 'private, no-store')->header('Vary', 'X-Async-Fragment')
            ->header('X-Async-Fragment', $request->header('X-Async-Fragment') === '1' ? '1' : '0');
    }

    /** Native forms keep the bank hand-off outside fragment navigation. */
    public function submit(Request $request, int $competitionId, TeamEnrollmentView $enrollment): mixed
    {
        abort_unless(config('teams.dashboard_enabled'), 404);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        Gate::forUser($actor)->authorize('accessDashboard', Team::class);
        $competition = Competition::query()->visible()->where('is_team', 1)->findOrFail($competitionId);
        abort_unless($competition->canViewPrivateCompetition($actor), 404);
        $data = $request->validate([
            'team'=>['required','string','size:26'], 'operation'=>['required','in:register,quote,pay,complete,withdraw,roster'],
            'theme'=>['nullable','in:light,dark'], 'consent'=>['accepted'],
        ]);
        $team = $enrollment->teams($actor, $competition)->firstWhere('public_id', $data['team']);
        abort_unless($team instanceof Team, 404);
        abort_if($actor->hasActiveRestriction(UserRestrictionType::COMPETITION_BLOCK), 403);
        $url = route('dashboard.teams.competitions.registration', ['competitionId'=>$competition->id,'team'=>$team->public_id,'theme'=>$data['theme'] ?? 'light']);
        $operation = $data['operation'];
        if (in_array($operation, ['pay','complete'], true)) {
            $id = $request->validate(['intent'=>['required','uuid']])['intent'];
            abort_unless(DB::table('team_competition_gateway_intents')->where('id',$id)->where('actor_id',$actor->id)
                ->where('team_id',$team->id)->where('competition_id',$competition->id)->exists(), 404);
            if ($operation === 'pay') {
                if ($reason = $enrollment->closedReason($competition)) {
                    throw ValidationException::withMessages(['competition'=>$reason]);
                }
                return app(TeamCompetitionGateway::class)->pay($actor,$id);
            }
            app(TeamCompetitionGateway::class)->complete($actor,$id);
            return AsyncFormResponse::success($request,redirect()->to($url)->with('team_notice','ثبت‌نام تیم تکمیل شد.'));
        }
        $participant = $competition->participants()->where('participant_type',$team->getMorphClass())
            ->where('participant_id',$team->id)->first();
        if ($operation === 'withdraw') {
            abort_unless($participant, 404);
            $refund = app(TeamCompetitionPayment::class)->withdraw($actor,$participant);
            return AsyncFormResponse::success($request,redirect()->to($url)->with('team_notice','انصراف ثبت شد. مبلغ استرداد: '.number_format($refund).' تومان.'));
        }
        $roster = $request->validate([
            'starters'=>['required','array','list','max:65535'],'starters.*'=>['required','integer','min:1','distinct'],
            'reserves'=>['sometimes','array','list','max:65535'],'reserves.*'=>['required','integer','min:1','distinct'],
        ]);
        $starters = array_map('intval',$roster['starters']);
        $reserves = array_map('intval',$roster['reserves'] ?? []);
        if ($operation === 'roster') {
            abort_unless($participant,404);
            $revision = $request->validate(['revision'=>['required','integer','min:1']])['revision'];
            app(TeamCompetitionRoster::class)->replace($actor,$team,$competition,$participant,$starters,$reserves,(int) $revision);
            return AsyncFormResponse::success($request,redirect()->to($url)->with('team_notice','ترکیب تیم به‌روزرسانی شد.'));
        }
        $reason = $enrollment->closedReason($competition);
        if ($participant || $reason) {
            throw ValidationException::withMessages(['competition'=>$reason ?? 'این تیم قبلاً ثبت‌نام کرده است.']);
        }
        $quote = $request->validate(['amount'=>['required','integer','between:0,9999999999999'],
            'percentage'=>['required','integer','between:0,100'],'source'=>['required','in:free,personal,team,gateway']]);
        $amount = (int) $quote['amount'];
        $percentage = (int) $quote['percentage'];
        if ($amount !== (int) $competition->entry_price || $percentage !== (int) $competition->team_refund_percentage) {
            throw ValidationException::withMessages(['amount'=>'هزینه یا شرایط استرداد تغییر کرده است.']);
        }
        if (($amount === 0) !== ($quote['source'] === 'free')) {
            throw ValidationException::withMessages(['source'=>'روش پرداخت با مبلغ ثبت‌نام سازگار نیست.']);
        }
        if ($operation === 'quote' || $quote['source'] === 'gateway') {
            abort_unless($quote['source'] === 'gateway',422);
            $result = app(TeamCompetitionGateway::class)->quote($actor,$team,$competition,$starters,$reserves,$amount,$percentage);
            return AsyncFormResponse::success($request,redirect()->to($url)->with('team_notice',$result['need_payment']
                ? 'کسری موجودی محاسبه شد؛ پرداخت بانکی را جداگانه تأیید کنید.'
                : 'موجودی کافی است؛ ثبت‌نام با کیف پول شخصی را انتخاب کنید.'));
        }
        $registration = app(TeamCompetitionRegistration::class);
        match ($quote['source']) {
            'free'=>$registration->register($actor,$team,$competition,$starters,$reserves),
            'personal'=>$registration->registerPaid($actor,$team,$competition,$starters,$reserves,$amount,$percentage),
            'team'=>$registration->registerTeamFunded($actor,$team,$competition,$starters,$reserves,$amount,$percentage),
        };
        return AsyncFormResponse::success($request,redirect()->to($url)->with('team_notice','ثبت‌نام تیم با موفقیت انجام شد.'));
    }
}
