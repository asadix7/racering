<?php

namespace App\Http\Controllers\Dashboard;

use App\Competition\Commands\CommandHandler;
use App\Http\Controllers\Controller;
use App\Enums\MatchStatus;
use App\Http\Requests\ValidateAjaxRequestList;
use App\Models\Competition\Competition;
use App\Models\Traits\MatchModelTrait;
use App\Models\User;
use App\Services\Complaint\ComplaintService;
use App\Services\Complaint\ComplaintServiceInterface;
use App\Services\Match\MatchResponseService;
use App\Services\Match\MatchService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MatchesController extends Controller
{
    //
    public const MATCHES_PER_PAGE = 10;

    public User $user;

    /**
     * @param  MatchService  $matchesService
     * @param  ComplaintService  $complaintService
     * @param  CommandHandler  $commandHandler
     */
    public function __construct(
        protected MatchService $matchesService,
        protected ComplaintServiceInterface $complaintService,
        protected CommandHandler $commandHandler,
        protected MatchResponseService $responseService,
    ) {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $this->user = Auth::user();
            return $next($request);
        });
    }

    public function myMatches()
    {
        return view('frontend.dashboard.myMatches', [
            'user' => $this->user,
        ]);
    }


    public function ajaxMyMatches(ValidateAjaxRequestList $request): array
    {
        $result['currentPage'] = $page = max(1, (int) $request->get('page', 1));
        $result['perPage']     = self::MATCHES_PER_PAGE;
        $skip                  = ($page - 1) * self::MATCHES_PER_PAGE;

        try {
            // type 0 ("همه") lists every competition type; each type lives in its own table
            $type  = (int) $request->get('type', 0);
            $types = $type ? [$type] : array_column(config('app.competitionTypesSlug'), 'type_id');

            $result['countAll'] = 0;
            $matches            = collect();
            foreach ($types as $listType) {
                $request->merge(['type' => $listType]);
                $eloquentBuilderResult = $this->matchesService->setActiveModel($request, $this->user);
                $result['countAll'] += $eloquentBuilderResult->count();
                // the first (skip + per page) rows of every type cover this page of the merged list
                $matches = $matches->concat(
                    $eloquentBuilderResult->reorder()->orderBy('created_at', 'desc')->take($skip + self::MATCHES_PER_PAGE)->get()
                );
            }

            // newest matches first
            $result['items'] = $matches->sortByDesc('created_at')->slice($skip, self::MATCHES_PER_PAGE)->values()
                ->map(function ($match) {
                    return $this->getTableCell($match);
                });
            return $result;
        }
        catch (\Exception $exception) {
            $result['ok']  = false;
            $result['msg'] = $exception->getMessage();
            $result['l'] = $exception->getLine();
            $result['c'] = $exception->getFile();
            return $result;
        }
    }

    private function getTableCell($match)
    {
        /** @var MatchModelTrait $match */
        /** @var Competition $competition */

        $competition = $match->competition()->first();
        $game        = $match->competition->game();
        $matchInfo   = $match->result();
        $host        = $matchInfo["host"];
        $guest       = $matchInfo["guest"];
        $winner      = $matchInfo["winner"];
        $status      = $match->status;
        $statusText  = $match->status();
        $endTime     = !is_null($match->getEndTime()) ? PdateFormat($match->getEndTime(), 'j F Y H:i') : "-";



        $setMatchTimeBtn   = $this->matchesService->renderSetMatchTimeBtn($match, $competition, $endTime, $this->user);
        $setMatchResultBtn = $this->matchesService->renderSetResultBtn($match, $competition, $endTime, $this->user);
        $setComplaintBtn   = $this->matchesService->renderComplaintBtn($match, $competition);

        return [
            'id'         => $competition->id,
            'title'      => $competition->title,
            'step'       => $match->getNameOfStep(),
            'url'        => $competition->url(),
            'statusText' => $statusText,
            'game'       => [
                'name' => $game ? $game->name() : '',
                'url'  => $game ? $game->url() : '#',
            ],
            'matchInfo'                   => $matchInfo,
            'endTime'                     => $endTime,
            'type'                        => $competition->type()->get('name'),
            'filled'                      => $competition->filledCapacity(),
            'is_online'                   => $competition->is_online,
            'createdAt'                   => verta($competition->created_at)->format('j F Y H:i'),
            'status'                      => config("app.competitionStatuses.{$status}"),
            'editUrl'                     => route('dashboard.competitions.edit', $competition->id),
            'setMatchTimeConversationBtn' => $setMatchTimeBtn   ?? "",
            'setMatchResultBtn'           => $setMatchResultBtn ?? "",
            'setComplaintBtn'             => $setComplaintBtn   ?? "",

            // plain fields for the redesigned matches table
            'matchId'     => $match->id,
            'image'       => (string) $competition->thumbnail(),
            'statusCode'  => (int) $status,
            'statusLabel' => MatchStatus::tryFrom((int) $status)?->label() ?? '',
            'host'        => $this->matchSide($match, 'host'),
            'guest'       => $this->matchSide($match, 'guest'),
            'winnerSide'  => $this->winnerSide($match),
            'deadline'    => $this->dateParts($match->getEndTime()),
            'time'        => $this->timeCell($match, $competition, $endTime),
            'result'      => $this->resultCell($match, $competition, $endTime),
            'complaintUrl' => $this->complaintService->canComplaint($competition, $match) && !$match->latestComplaint($this->user->id)
                ? route('dashboard.tickets.create', ['mid' => $match->id, 'mty' => $match->getMatchTypeID(), 'cid' => $competition->id])
                : null,
        ];
    }

    private function dateParts($date): ?array
    {
        if (is_null($date)) {
            return null;
        }
        $verta = verta($date);

        return [
            'date' => $verta->format('Y/n/j'),
            'time' => $verta->format('H:i'),
            'long' => $verta->format('l j F Y'),
            'text' => $verta->format('j F Y H:i'),
            'ts'   => Carbon::parse($date)->timestamp,
        ];
    }

    private function matchSide($match, string $side): ?array
    {
        if (!($side === 'host' ? $match->has_host() : $match->has_guest())) {
            return null;
        }
        $participant = $match->{$side}()->first();
        $player      = optional($participant)->participant;

        return [
            'name'   => $participant ? $participant->displayName(false) : '',
            'avatar' => $player && method_exists($player, 'avatar') ? $player->avatar() : asset('assets/img/default.jpg'),
            'score'  => (int) $match->{$side . '_score'},
            'userId' => optional($participant)->participant_id,
            'url'    => $participant ? $participant->getPlayerProfileLink() : '',
        ];
    }

    // the winner column holds a participant id or "tie"; the result form speaks host / guest / tie
    private function winnerSide($match): ?string
    {
        if (is_null($match->winner) || $match->winner === '') {
            return null;
        }
        if ($match->winner === 'tie') {
            return 'tie';
        }
        if ((string) $match->winner === (string) $match->host_id) {
            return 'host';
        }
        return (string) $match->winner === (string) $match->guest_id ? 'guest' : null;
    }

    private function timeCell($match, Competition $competition, $endTime): array
    {
        if (!$competition->is_online) {
            return ['mode' => 'none'];
        }
        if ($match->haveStartTime()) {
            return ['mode' => 'fixed'] + $this->dateParts($match->start_at);
        }
        if (!$match->allowSetTime()) {
            return ['mode' => 'none'];
        }

        $proposals = $match->getMatchTimeConversation()->whereNotNull('start_at')->get()
            ->unique('user_id')
            ->map(function ($row) {
                return [
                    'userId' => $row->user_id,
                    'name'   => optional($row->user)->displayName(false),
                    'avatar' => optional($row->user)->avatar() ?? asset('assets/img/default.jpg'),
                    'mine'   => $row->user_id === $this->user->id,
                ] + $this->dateParts($row->start_at);
            })->values();

        return [
            'mode'      => 'action',
            'state'     => $competition->canManage(\App\Enums\CompetitionAdminPermission::SET_TIME->value) ? 6 : $match->getMatchTimeConversationActionState($this->user->id),
            'cpId'      => $competition->id,
            'pid'       => $match->getCurrentUserParticipantID($this->user->id),
            'lastId'    => optional($match->getMatchTimeConversation()->whereNotNull('start_at')->first())->id ?? 0,
            'deadline'  => $this->dateParts($match->getEndTime()),
            'proposals' => $proposals,
        ];
    }

    // the score a player submitted, shown on both sides while it is waiting or under dispute
    private function proposalScores($proposal): array
    {
        $proposed = (string) $proposal->winner;

        return [
            'hostScore'  => (int) $proposal->host_score,
            'guestScore' => (int) $proposal->guest_score,
            'winnerSide' => in_array($proposed, ['host', 'guest', 'tie'], true) ? $proposed : null,
        ];
    }

    private function resultCell($match, Competition $competition, $endTime): array
    {
        $winnerSide = $this->winnerSide($match);
        $winnerName = $winnerSide === 'tie' ? 'مساوی' : optional($this->matchSide($match, $winnerSide ?? 'host'))['name'];
        $isManager  = $competition->canManage(\App\Enums\CompetitionAdminPermission::SET_RESULT->value);

        // a result one player submitted waits for the other player's answer
        if (!$isManager && ($offer = $this->responseService->resultOffer($this->user, $match))) {
            return ['mode' => 'confirm', 'cpId' => $competition->id] + $offer;
        }
        if (!$isManager && ($pending = $match->pendingResultProposal())) {
            // the submitted score is shown in the players' score slot until the opponent answers
            return ['mode' => 'waiting'] + $this->proposalScores($pending);
        }
        // the rejected result is kept for review; only the player who rejected it can file the complaint
        if (!$isManager && ($disputed = $match->disputedResultProposal())) {
            $scores = $this->proposalScores($disputed);
            if ((int) $disputed->responder_id !== (int) $this->user->id) {
                return ['mode' => 'disputed'] + $scores;
            }
            // once the complaint is filed the button leads to it instead of the empty form
            $filed = $match->latestComplaint($this->user->id);

            if ($filed) {
                return ['mode' => 'disputed', 'url' => route('dashboard.complaints.show', $filed->id)] + $scores;
            }
            // no complaint yet: the player may still confirm the result; the red complaint button stays in its own column
            $offer = $this->responseService->resultOffer($this->user, $match, true);

            return $offer
                ? ['mode' => 'confirm', 'rejected' => true, 'cpId' => $competition->id] + $offer
                : ['mode' => 'none'];
        }

        if ($competition->is_online && $match->canSetResult()
            && ($isManager || in_array($this->user->id, $match->getPlayerUserIDs()))
            && (!$match->isEnd() || $isManager)) {
            return [
                'mode'   => 'action',
                'cpId'   => $competition->id,
                'ctype'  => (int) $competition->type,
                'isEnd'  => $match->isEnd(),
                // only the organizer closes a match by hand; players' results end it once confirmed
                'canEnd' => $isManager,
                'winner' => $winnerSide ? ['side' => $winnerSide, 'name' => $winnerName] : null,
            ];
        }

        return $winnerSide ? ['mode' => 'winner', 'side' => $winnerSide, 'name' => $winnerName] : ['mode' => 'none'];
    }


    // Accept / reject a proposed start time or a submitted result (notification lists, site-wide popup)
    public function respond(Request $request): array
    {
        $request->validate([
            'kind'     => ['required', 'in:time,result'],
            'decision' => ['required', 'in:accept,reject'],
            'match_id' => ['required', 'string'],
            'type'     => ['required', 'integer'],
        ]);

        $match = $this->responseService->findMatch((int) $request->get('type'), $request->get('match_id'));
        if (!$match) {
            return ['ok' => false, 'msg' => 'بازی یافت نشد'];
        }

        try {
            if ($request->get('kind') === 'time') {
                if ($request->get('decision') === 'accept') {
                    return ['ok' => true, 'msg' => $this->responseService->acceptTime($this->user, $match)];
                }
                // rejecting opens the time popup on the matches page
                $offer = $this->responseService->timeOffer($this->user, $match);
                if (!$offer) {
                    return ['ok' => false, 'msg' => 'این پیشنهاد زمان دیگر در انتظار پاسخ شما نیست'];
                }
                return ['ok' => true, 'redirect' => $offer['matchesUrl']];
            }

            if ($request->get('decision') === 'accept') {
                return ['ok' => true, 'msg' => $this->responseService->acceptResult($this->user, $match)];
            }
            return [
                'ok'       => true,
                'msg'      => 'نتیجه رد شد؛ دلیل اعتراض خود را ثبت کنید',
                'redirect' => $this->responseService->rejectResult($this->user, $match),
            ];
        } catch (Exception $exception) {
            return ['ok' => false, 'msg' => $exception->getMessage()];
        }
    }

    // The opponent's time proposal shown in a popup on every page until it is answered
    public function pendingTimeOffer(): array
    {
        return ['ok' => true] + $this->responseService->pendingActions($this->user);
    }

    public function actionHandler(Request $request, $competition_id)
    {
        $competition_id = (int)$competition_id;
        $competition    = $this->getCompetition($competition_id);
        $this->commandHandler->registerBaseMatchCommands();
        $action = $request->get('action');
        try {
            return $this->commandHandler->handle($action, $competition);
        } catch (Exception $exception) {
            return [
                'ok'  => false,
                'msg' => $exception->getMessage(),
            ];
        }
    }


    private function getCompetition($competition_id)
    {
        $competition = Competition::firstWhere('id', $competition_id);
        if (is_null($competition)) {
            abort(404);
        }
        return $competition;
    }
}
