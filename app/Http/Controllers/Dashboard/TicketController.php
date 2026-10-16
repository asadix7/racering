<?php

namespace App\Http\Controllers\Dashboard;

use App\Competition\Commands\Traits\CompetitionMatchesTrait;
use App\Competition\CompetitionStrategyFactory;
use App\Enums\ComplaintStatus;
use App\Events\TicketNewMessageAdded;
use App\Events\TicketSaved;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\TicketRequest;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Competition\Competition;
use App\Models\Ticket;
use App\Models\Traits\MatchModelTrait;
use App\Rules\HTMLContent;
use App\Services\Complaint\ComplaintService;
use App\Services\Complaint\ComplaintServiceInterface;
use App\Services\Ticket\TicketService;
use App\Services\Ticket\TicketServiceInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;

class TicketController extends Controller
{
    use CompetitionMatchesTrait;

    private const TICKET_PER_PAGE = 10;

    //Get Authenticated User
    private $user;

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

    //my Tickets
    public function myTickets()
    {
        return view('frontend.dashboard.tickets', $this->ticketsViewData(false));
    }

    //my Tickets Search & Pagination
    public function ajaxTickets(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'page'   => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'integer', 'in:1,2,4'],
            's'      => ['nullable', 'string'],
        ]);
        $result = [];
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first();
            return $result;
        }

        $result['currentPage'] = $page = $request->get('page', 1);
        $result['perPage']     = self::TICKET_PER_PAGE;
        $skip                  = ($page - 1) * self::TICKET_PER_PAGE;

        $tickets = $this->user->tickets();

        if ($request->has('s')) {
            $search = $request->get('s');
            $tickets->where(function ($query) use ($search) {
                $query->where('id', 'LIKE', "%$search%")
                    ->orWhere('subject', 'LIKE', "%$search%");
            });
        }
        if ($request->has('status')) {
            $status_id = $request->get('status');
            if ($status_id == 1) {
                // وضعیت انتظار
                $tickets->whereIn('status', [1, 3]);
            } else {
                $tickets->where('status', $status_id);
            }
        }
        $result['countAll'] = $tickets->count();
        $result['tickets']  = $tickets->latest()
            ->skip($skip)
            ->take(self::TICKET_PER_PAGE)
            ->get()
            ->map(function ($ticket) {
                /** @var Ticket $ticket */

                $lastMessage = $ticket->messages()->latest()->first();
                $category    = $ticket->categories->first();
                $data        = [
                    'id'          => $ticket->id,
                    'subject'     => $ticket->subject,
                    'url'         => $ticket->url(),
                    'department'  => $category ? ($category->parent->name ?? $category->name) : '-',
                    'competition' => $ticket->competition_id ? 'AT-' . $ticket->competition_id : '-',
                    'createdAt'   => verta($ticket->created_at)->format('j F Y'),
                    'statusId'    => $ticket->status,
                    'status'      => $lastMessage ? $ticket->getStatusName() : 'بدون پیام',
                ];
                return $data;
            });

        return $result;
    }

    // Show Tickets
    public function showTicket($ticket_id)
    {
        $ticket = $this->user->tickets()->firstWhere('id', $ticket_id);
        if (is_null($ticket)) {
            abort(404);
        }
        $messages    = $ticket->messages()->oldest()->get();
        $lastMessage = $messages->last();
        $counterpart = null;
        foreach ($messages->reverse() as $message) {
            if ($message->user_id !== $this->user->id) {
                $counterpart = $message->user();
                break;
            }
        }
        return view('frontend.dashboard.ticket', [
            'user'        => $this->user,
            'ticket'      => $ticket,
            'messages'    => $messages,
            'lastMessage' => $lastMessage,
            'counterpart' => $counterpart,
        ]);
    }

    // Reply Message
    public function replyTicket($ticket_id, Request $request)
    {
        $request->validate([
            'message'       => ['required', 'string', new HTMLContent()],
            'attachments'   => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'mimes:png,jpg,pdf,doc,docx,zip,rar,7z,mp3', 'max:10240'],
        ]);
        $ticket = $this->user->tickets()->firstWhere('id', $ticket_id);
        if (is_null($ticket)) {
            abort(404);
        }

        //Send Message
        $message = $this->sendTicketMessage($ticket, collect([
            'text'        => $request->message,
            'attachments' => $request->attachments,
            'user'        => $this->user,
        ]));


        //Show Ticket
        if (!$message) {
            return Redirect::back()->withErrors(['مشکلی در ارسال پاسخ رخ داد']);
        }
        return Redirect::route('dashboard.tickets.show', $ticket->id);
    }

    // Delete one of my tickets together with its messages
    public function deleteTicket($ticket_id)
    {
        $ticket = $this->user->tickets()->firstWhere('id', $ticket_id);
        if (is_null($ticket)) {
            abort(404);
        }

        // Tickets opened for a complaint are part of the complaint's record
        if ($ticket->complatint()->exists()) {
            return response()->json(['ok' => false, 'msg' => 'این تیکت مربوط به یک اعتراض است و قابل حذف نیست'], 422);
        }

        DB::transaction(function () use ($ticket) {
            $ticket->messages()->delete();
            $ticket->categories()->detach();
            $ticket->delete();
        });

        return response()->json(['ok' => true]);
    }

    // Create new Ticket
    public function createTickets(Request $request)
    {
        $mid = $request->get('mid');
        $mty = (int)$request->get('mty');
        if ($mty == CompetitionStrategyFactory::ELIMINATION) {
            if (!isValidUuid($mid)) {
                abort(404);
            }
        } else {
            $mid = (int)$mid;
        }


        return view('frontend.dashboard.tickets', $this->ticketsViewData(true, $mty));
    }

    // Data shared by the tickets list and its "new ticket" modal
    private function ticketsViewData(bool $openModal, int $mty = 0): array
    {
        [$departments, $parents] = $this->loadTicketDepartments($mty);

        $competitions = $this->user->competitions()->latest()->take(5)->get()->merge($this->user->participatedCompetitions()->latest()->take(5)->get())->unique('id')->pluck('id');

        return [
            'user'         => $this->user,
            'parents'      => $parents,
            'competitions' => $competitions,
            'openModal'    => $openModal,
        ];
    }

    // Store new Ticket
    public function storeTickets(TicketRequest $request)
    {
        $ticket = $this->ticketService->createNewTicket(
            $this->user,
            collect([
                'subject'        => Category::find($request->get('department_id'))->name ?? $request->get('subject'),
                'competition_id' => $request->get('competition_id'),
                'department_id'  => $request->get('department_id'),
            ])
        );

        //Send Ticket Message
        $message = $this->sendTicketMessage($ticket, collect([
            'text'        => $request->message,
            'attachments' => $request->attachments,
            'user'        => $this->user,
        ]));



        if (!$message) {
            $ticket->delete();
            return Redirect::back()->withErrors(['مشکلی در ایجاد تیکت رخ داد']);
        }
        $announcement                 = new Announcement();
        $announcement->title          = $ticket->subject;
        $announcement->description    = $request->get('message');
        $announcement->save();


        TicketSaved::dispatch($ticket, $announcement);

        $this->handelComplaint($request, $ticket);

        return  Redirect::route('dashboard.tickets.show', $ticket->id);
    }

    // Send Ticket Messages
    private function sendTicketMessage(Ticket $ticket, $data): bool
    {
        if (!$this->ticketService->addMessage($ticket, $data)) {
            return false;
        }
        if ($ticket->messages()->count() > 1){
            $announcement                 = new Announcement();
            $announcement->title          = $ticket->subject;
            $announcement->description    = $data['text'];
            $announcement->save();
            $notifyUser = false;
            TicketNewMessageAdded::dispatch($ticket, $announcement,$notifyUser);
        }
        return $this->ticketService->changeTicketStatus($ticket);
    }

    private function loadTicketDepartments(int $mty)
    {
        $departments = Category::where('type', morphName(Ticket::class))
            ->whereNotIn('slug', ['report'])
            ->with('children')
            ->get()
            ->groupBy('parent_id');

        $parents = $departments->get(null);

        if ($mty > 0) {
            $parents = $parents->where('id', Ticket::COMPLAIN_CAT_ID);
        } else {
            $parents = $parents->where('children', '!=', null);
        }


        return [$departments, $parents];
    }

    private function handelComplaint(TicketRequest $request, $ticket): bool|\App\Models\Complaint
    {
        if (!($request->get("mid"))) {
            return false;
        }
        $competitionID =(int)$request->get('competition_id');
        $competition = Competition::query()->findOrFail($competitionID);

        /** @var MatchModelTrait $match */
        $match = $this->getMatch($competition, $request->get('mid'), $request->participantId);

        $competitorID = $match->getCompetitorInMatch($this->user->id)->participant_id ?? 0;
        if(empty($competitorID)){
            return Redirect::back()->withErrors(['کاربر رقیب شما یافت نشد']);
        }


        $data = [
            'user_id'        => $this->user->id,
            'competition_id' => $competitionID,
            'competitor_user_id' => (int) $competitorID,
            'ticket_id'      => $ticket->id,
            'matchable_id'   => $request->get('mid'), // assuming 'mid' is the match ID
            'matchable_type' => CompetitionStrategyFactory::getMorphNameOfType($request->get("mty")), // match type (e.g., 'group_matches', 'league_matches', 'matches')
            'status'         => ComplaintStatus::PENDING,
        ];

        return $this->complaintService->createComplaint($data);
    }
}
