<?php

namespace App\Http\Controllers\Dashboard;

use App\Competition\CompetitionStrategyFactory;
use App\Enums\ComplaintStatus;
use App\Enums\TicketStatus;
use App\Notifications\ticket\TicketSavedAnnouncement;
use Illuminate\Support\Facades\Notification;
use App\Models\Announcement;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\ComplaintListRequest;
use App\Http\Requests\Dashboard\ComplaintReplyRequest;
use App\Models\Competition\Competition;
use App\Models\Complaint;
use App\Models\Ticket;
use App\Models\Traits\MatchModelTrait;
use App\Models\User;
use App\Services\Complaint\ComplaintService;
use App\Services\Complaint\ComplaintServiceInterface;
use App\Services\Ticket\TicketService;
use App\Services\Ticket\TicketServiceInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Optional;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    private const PER_PAGE = 10;
    private User $user;

    /**
     * @param  ComplaintService  $complaintService
     * @param  TicketService  $ticketService
     */
    public function __construct(
        protected ComplaintServiceInterface $complaintService,
        protected TicketServiceInterface $ticketService
    ) {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $this->user = Auth::user();
            return $next($request);
        });
    }

    public function myComplaints(): View
    {
        return view('frontend.dashboard.Complaint.list', [
            'user'    => $this->user,
            'statues' => $this->complaintService->allStatus(),
        ]);
    }

    public function ajaxList(ComplaintListRequest $request): array
    {
        $result['currentPage'] = $page = (int) $request->get('page', 1);
        $result['perPage']     = self::PER_PAGE;
        $skip                  = ($page - 1) * self::PER_PAGE;

        $eloquentBuilderResult = $this->complaintService->getComplaints($request, $this->user);

        $result['countAll'] = $eloquentBuilderResult->count();
        $result['rows']     = $eloquentBuilderResult->latest()->skip($skip)->take(self::PER_PAGE)
            ->get()->map(function ($row) {
                return $this->formatComplaintData($row);
            });
        return $result;
    }

    private function formatComplaintData(Complaint $row): array
    {
        /** @var User $senderData */
        /** @var MatchModelTrait $matchable */
        /** @var Competition $competition */
        /** @var Ticket $ticket */
        /** @var Complaint $row */

            $complaintID = $row->id;
            $senderData  = $row->user;
            $ticket      = $row->ticket;
            $competition = $row->competition;
            $matchable   = $row->matchable;
            $matchTypeID = CompetitionStrategyFactory::getMorphTypeOfName($row->matchable_type);


            $matchLink = Optional($matchable)->getMatchLink();


        //getMorphTypeOfName

        $updatedAt = $ticket->messages()->latest()->first()->created_at;
        $game      = $competition->game();

        return [
            'nameWithLink'         => $senderData->displayNameWithlink(),
            'subject'              => $ticket->subject,
            'competitionManageUrl' => $competition->canManage(\App\Enums\CompetitionAdminPermission::COMPLAINTS->value) ? " <a href='{$matchLink}'>{$competition->title}-(" . ($competition->is_owner() ? 'مالک' : 'ادمین') . ")</a>" : $competition->displayNameWithLink(),
            'matchResult'          => is_null($matchable) ? "-" : $matchable->result(),
            'complaintID'          => $row->id,
            'complaintStatus'      => ComplaintStatus::getStatusName($row->status),
            'url'                  => route('dashboard.complaints.show', $row->id),
            'lastUpdate'           => PdateFormat($updatedAt),

            // plain fields for the redesigned protests table
            'statusId'    => (int) $row->status,
            'competition' => [
                'title' => $competition->title,
                'url'   => $competition->url(),
                'image' => $game ? (string) (getImage($game->gamePictures, 0, 'sm-thumb') ?: '') : '',
                'game'  => $game ? $game->name() : '',
            ],
            'requester'   => [
                'name'   => $senderData->displayName(false),
                'avatar' => $senderData->avatar(),
                'url'    => $senderData->url(),
            ],
            'host'        => $this->matchSide($matchable, 'host'),
            'guest'       => $this->matchSide($matchable, 'guest'),
            'updatedDate' => verta($updatedAt)->format('Y/n/j'),
            'updatedTime' => verta($updatedAt)->format('H:i'),
        ];
    }

    private function matchSide($matchable, string $side): ?array
    {
        if (is_null($matchable) || !($side === 'host' ? $matchable->has_host() : $matchable->has_guest())) {
            return null;
        }
        $participant = $matchable->{$side}()->first();
        $player      = optional($participant)->participant;

        return [
            'name'   => $participant ? $participant->displayName(false) : '',
            'avatar' => $player && method_exists($player, 'avatar') ? $player->avatar() : asset('assets/img/default.jpg'),
            'url'    => $player && method_exists($player, 'url') ? $player->url() : null,
            'score'  => (int) $matchable->{$side . '_score'},
        ];
    }

    public function show(int $id)
    {
        $row         = $this->complaintService->getComplaintById($id, $this->user);
        $ticket      = $row->ticket;
        $lastMessage = $ticket->messages()->latest()->first();
        $competition = $row->competition;



        return view('frontend.dashboard.Complaint.show', [
            'user'                    => $this->user,
            'allowChangeStatus'       => $this->isCompetitionOwner($row, $this->user),
            'allowRequestToAdmin'     => $this->canRequestToAdmin($row),
            'canOwnerChangeStatus'    => $this->canOwnerChangeStatus($row),
            'row'                     => $row,
            'ticket'                  => $ticket,
            'lastMessage'             => $lastMessage,
            'availableStatusForOwner' => $this->complaintService->getAvailableStatusForOwner(),
            'lastUser'                => $lastMessage->user(),
        ]);
    }

    public function reply($id, ComplaintReplyRequest $request)
    {
        $ComplaintRow = $this->complaintService->getComplaintById($id, $this->user);
        $ticket       = $ComplaintRow->ticket;
        if (is_null($ticket)) {
            abort(404);
        }
        //Send Message
        $message = $this->sendTicketMessage($ticket, collect([
            'text'        => $request->message,
            'attachments' => $request->attachments,
            'user'        => $this->user,
        ]));
        if (!$message) {
            return Redirect::back()->withErrors(['مشکلی در ارسال پاسخ رخ داد']);
        }


        $this->changeStatues($ComplaintRow, $request);


        return Redirect::route('dashboard.complaints.show', $id);
    }

    private function isCompetitionOwner(Complaint $complaint, User $user): bool
    {
        return  $this->complaintService->allowChangeStatus($complaint, $user);
    }
    private function isComplaintOwner(Complaint $complaint, User $user): bool
    {
        return  $this->complaintService->isComplaintOwner($complaint, $user);
    }

    private function canOwnerChangeStatus(Complaint $complaint): bool
    {
        return  $this->complaintService->canOwnerChangeStatus($complaint);
    }
    private function canRequestToAdmin(Complaint $complaint): array
    {

        return  $this->complaintService->allowRequestToAdmin($complaint, $this->user);
    }


    private function sendTicketMessage(Ticket $ticket, Collection $data): bool
    {
        return  $this->ticketService->addMessage($ticket, $data);
    }

    private function changeStatues(Complaint $ComplaintRow, ComplaintReplyRequest $request)
    {
        $ticketStatus    = TicketStatus::WAITING;
        $ticket          = $ComplaintRow->ticket;
        $complaintStatus = $request->get("status");

        if ($this->isCompetitionOwner($ComplaintRow, $this->user)) {
            $ticketStatus = TicketStatus::ANSWER;
            if (!$this->canOwnerChangeStatus($ComplaintRow) || is_null($complaintStatus)) {
                $complaintStatus = $ComplaintRow->status;
            }
        } elseif ($complaintStatus > 0 && $this->canRequestToAdmin($ComplaintRow)) {
            $complaintStatus = ComplaintStatus::ADMIN_CHECK->value;
        } else {
            // the complainant and the opponent can only escalate to the admin, never set a verdict
            $complaintStatus = $ComplaintRow->status;
        }

        $escalated = (int) $complaintStatus === ComplaintStatus::ADMIN_CHECK->value
            && (int) $ComplaintRow->status !== ComplaintStatus::ADMIN_CHECK->value;

        $this->complaintService->changeComplaintStatus($ComplaintRow, $complaintStatus);

        if ($escalated) {
            // only now does the site admin hear about the complaint
            $announcement              = new Announcement();
            $announcement->title       = $ticket->subject;
            $announcement->description = $request->get('message');
            $announcement->save();

            // SMS only the organizer and the players (pro + SMS enabled); the site admin gets an in-app notice only
            $parties = collect([$ComplaintRow->competition->user, $ComplaintRow->user, $ComplaintRow->competitor])
                ->filter()->unique('id')->reject(fn ($u) => $u->id === $this->user->id || $u->isAdmin());
            $admins = User::query()->whereIn('id', array_column(getAdminUsers(), 'id'))->get();
            try {
                Notification::send($parties, new TicketSavedAnnouncement($announcement, $ticket, true, true));
                Notification::send($admins, new TicketSavedAnnouncement($announcement, $ticket, false));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $this->ticketService->changeTicketStatus($ticket, $ticketStatus);
    }

}
