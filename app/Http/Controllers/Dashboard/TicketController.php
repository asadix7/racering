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
use App\Models\Complaint;
use App\Notifications\ticket\TicketSavedAnnouncement;
use Illuminate\Support\Facades\Notification;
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

        // complaints are listed on the complaints page
        $tickets = $this->user->tickets()->whereDoesntHave('complatint');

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
        if ($complaint = $ticket->complatint) {
            return Redirect::route('dashboard.complaints.show', $complaint->id);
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
        if ($complaint = $ticket->complatint) {
            return Redirect::route('dashboard.complaints.show', $complaint->id);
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


        return view('frontend.dashboard.tickets', $this->ticketsViewData(true, $mty, (int) $request->get('cid')));
    }

    // Department and topic a complaint is always filed under
    private function complaintCategories(): array
    {
        $type = morphName(Ticket::class);

        // own department found by slug (never by a fixed id, which collides with other departments such as the competition review one)
        // `type` is not mass-assignable, so it is set explicitly; rows saved earlier without it are repaired here
        $parent = Category::where('slug', Ticket::COMPLAIN_CAT_SLUG)->whereNull('parent_id')
            ->where(fn ($q) => $q->where('type', $type)->orWhereNull('type'))
            ->orderByRaw('type IS NULL')->first()
            ?? new Category(['name' => 'اعتراض به نتیجه مسابقه', 'slug' => Ticket::COMPLAIN_CAT_SLUG]);
        $this->ensureCategoryType($parent, $type);

        $topic = $parent->children()->where('slug', Ticket::COMPLAIN_TOPIC_SLUG)
            ->where(fn ($q) => $q->where('type', $type)->orWhereNull('type'))
            ->orderByRaw('type IS NULL')->first()
            ?? new Category(['name' => 'اعتراض به نتیجه بازی', 'slug' => Ticket::COMPLAIN_TOPIC_SLUG, 'parent_id' => $parent->id]);
        $this->ensureCategoryType($topic, $type);

        return [$parent, $topic];
    }

    private function ensureCategoryType(Category $category, string $type): void
    {
        if (!$category->exists || $category->type !== $type) {
            $category->type = $type;
            $category->save();
        }
    }

    // Data shared by the tickets list and its "new ticket" modal
    private function ticketsViewData(bool $openModal, int $mty = 0, int $cid = 0): array
    {
        [$departments, $parents] = $this->loadTicketDepartments($mty);
        $complaint = null;
        if ($mty > 0 && $cid > 0) {
            [$complaintParent, $complaintTopic] = $this->complaintCategories();
            $complaint = [
                'department'     => $complaintParent,
                'topic'          => $complaintTopic,
                'competition_id' => $cid,
            ];
        }

        $competitions = $this->user->competitions()->latest()->take(5)->get()->merge($this->user->participatedCompetitions()->latest()->take(5)->get())->unique('id')->pluck('id');

        return [
            'user'         => $this->user,
            'parents'      => $parents,
            'competitions' => $competitions,
            'openModal'    => $openModal,
            'complaint'    => $complaint,
        ];
    }

    // Store new Ticket
    public function storeTickets(TicketRequest $request)
    {
        $complaintData = null;
        if ($request->get('mid')) {
            // a complaint: department, topic and competition are fixed server-side
            $complaintData = $this->prepareComplaint($request);
            if (is_string($complaintData)) {
                return Redirect::back()->withInput()->withErrors([$complaintData]);
            }
            [$complaintParent, $complaintTopic] = $this->complaintCategories();
            if ($complaintTopic) {
                $request->merge(['department_id' => $complaintTopic->id, 'subject' => $complaintTopic->name]);
            }
            $request->merge(['competition_id' => $complaintData['competition_id']]);
        }

        $ticket = $this->ticketService->createNewTicket(
            $this->user,
            collect([
                'subject'        => Category::find($request->get('department_id'))->name ?? $request->get('subject'),
                'competition_id' => $request->get('competition_id'),
                'department_id'  => $request->get('department_id'),
            ])
        );

        // the complaint must exist before the first message/status change, otherwise listeners treat the ticket as a normal one and text the site admin
        $complaint = $complaintData
            ? $this->complaintService->createComplaint($complaintData + ['ticket_id' => $ticket->id])
            : null;

        //Send Ticket Message
        $message = $this->sendTicketMessage($ticket, collect([
            'text'        => $request->message,
            'attachments' => $request->attachments,
            'user'        => $this->user,
        ]));



        if (!$message) {
            $complaint?->delete();
            $ticket->delete();
            return Redirect::back()->withErrors(['مشکلی در ایجاد تیکت رخ داد']);
        }
        if ($complaint) {
            // goes to the organizer, not the site admin: the admin only sees it once escalated
            $this->notifyComplaintParties($complaint, $ticket, $request->get('message'));

            return Redirect::route('dashboard.complaints.show', $complaint->id);
        }

        $announcement                 = new Announcement();
        $announcement->title          = $ticket->subject;
        $announcement->description    = $request->get('message');
        $announcement->save();

        TicketSaved::dispatch($ticket, $announcement);

        return  Redirect::route('dashboard.tickets.show', $ticket->id);
    }

    // Send Ticket Messages
    private function sendTicketMessage(Ticket $ticket, $data): bool
    {
        if (!$this->ticketService->addMessage($ticket, $data)) {
            return false;
        }
        if ($ticket->messages()->count() > 1 && !$ticket->isPrivateComplaint()){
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
            ->whereNotIn('slug', $mty > 0 ? ['report'] : ['report', Ticket::COMPLAIN_CAT_SLUG, Ticket::COMPLAIN_TOPIC_SLUG, 'competition-review'])
            ->with('children')
            ->get()
            ->groupBy('parent_id');

        $parents = $departments->get(null);

        if ($mty > 0) {
            $parents = $parents->where('slug', Ticket::COMPLAIN_CAT_SLUG);
        } else {
            $parents = $parents->where('children', '!=', null);
        }


        return [$departments, $parents];
    }

    // Validates the complaint and returns its data, or an error message
    private function prepareComplaint(TicketRequest $request): array|string
    {
        $competition = Competition::query()->findOrFail((int) $request->get('competition_id'));

        /** @var MatchModelTrait $match */
        $match = $this->getMatch($competition, $request->get('mid'), $request->participantId);
        if (!$match || !$match->canUserComplain($this->user->id)) {
            if ($match && $match->isPlayerOfMatch($this->user->id) && $match->complaintDeadlinePassed()) {
                return 'مهلت ثبت اعتراض (تا ' . $match::complaintCloseMinutes() . ' دقیقه قبل از شروع مرحله بعد) به پایان رسیده است';
            }
            return 'امکان ثبت اعتراض برای این بازی وجود ندارد';
        }

        $competitorID = $match->getCompetitorInMatch($this->user->id)->participant_id ?? 0;
        if (empty($competitorID)) {
            return 'کاربر رقیب شما یافت نشد';
        }

        return [
            'user_id'            => $this->user->id,
            'competition_id'     => $competition->id,
            'competitor_user_id' => (int) $competitorID,
            'matchable_id'       => $request->get('mid'),
            'matchable_type'     => CompetitionStrategyFactory::getMorphNameOfType($request->get('mty')),
            'status'             => ComplaintStatus::PENDING,
        ];
    }

    // Tells the organizer and the opponent; the site admin is deliberately left out
    private function notifyComplaintParties(Complaint $complaint, Ticket $ticket, string $text): void
    {
        $announcement              = new Announcement();
        $announcement->title       = $ticket->subject;
        $announcement->description = $text;
        $announcement->save();

        $recipients = collect([$complaint->competition->user, $complaint->competitor])
            ->filter()->unique('id')->reject(fn ($u) => $u->id === $this->user->id);
        try {
            Notification::send($recipients, new TicketSavedAnnouncement($announcement, $ticket, true, true));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
