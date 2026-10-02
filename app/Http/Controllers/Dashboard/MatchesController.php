<?php

namespace App\Http\Controllers\Dashboard;

use App\Competition\Commands\CommandHandler;
use App\Http\Controllers\Controller;
use App\Http\Requests\ValidateAjaxRequestList;
use App\Models\Competition\Competition;
use App\Models\Traits\MatchModelTrait;
use App\Models\User;
use App\Services\Complaint\ComplaintService;
use App\Services\Complaint\ComplaintServiceInterface;
use App\Services\Match\MatchService;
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
        $result['currentPage'] = $page = (int) $request->get('page', 1);
        $result['perPage']     = self::MATCHES_PER_PAGE;
        $skip                  = ($page - 1) * self::MATCHES_PER_PAGE;

        try {

            $eloquentBuilderResult = $this->matchesService->setActiveModel($request, $this->user);


            $result['countAll'] = $eloquentBuilderResult->count();
            $result['items']    = $eloquentBuilderResult->reorder()->orderBy('start_at', 'asc')->skip($skip)->take(self::MATCHES_PER_PAGE)
                ->get()->map(function ($match) {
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
            'title'      => $competition->title . " " . $match->getNameOfStep(),
            'url'        => $competition->url(),
            'statusText' => $statusText,
            'game'       => [
                'name' => $game->name(),
                'url'  => $game->url(),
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
        ];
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
