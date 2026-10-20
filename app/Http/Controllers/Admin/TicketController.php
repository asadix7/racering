<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TicketStatus;
use App\Events\TicketNewMessageAdded;
use App\Events\TicketSaved;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Ticket;
use App\Rules\api\CategoryValidation;
use App\Rules\HTMLContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Morilog\Jalali\Jalalian;

class TicketController extends Controller
{
    public function index(Request $request)
    {

        $createFrom     = $request->createFrom     ?? 0;



        $limit = $request->limit ?? config('app.admin.pagination_limit');
        $page = $request->page ?? 1;

        // شمارش تیکت‌ها بر اساس وضعیت
        $ticketCounts = Ticket::query()->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get()->toArray();


        $presentable = Ticket::query()
            ->with(['user', 'categories'])
            ->when($request->category_id > 0, function ($query) use ($request) {
                return $query->whereHas('categories', function ($query) use ($request) {
                    $query->where('categories.id', $request->category_id);
                });
            })
            ->when($request->status > 0 , function ($query) use ($request) {
                return $query->where('status', $request->status );
            })
            ->when($request->subject, function ($query) use ($request) {
                return $query->where(function ($query) use ($request) {
                    $query->where('subject', 'LIKE', "%{$request->subject}%");
                });
            })
            ->when(!empty($createFrom), function ($query) use ($createFrom) {
                $from      = convert2english($createFrom);
                $fromParts = explode('-', $from);

                if (count($fromParts) == 5) {
                    [$fromYear, $fromMonth, $fromDay, $fromHour, $fromMinute] = $fromParts;
                    $fromDate   = (new Jalalian($fromYear, $fromMonth, $fromDay))->toCarbon();

                    return $query->whereDate('created_at', $fromDate);
                }
            })
            ->when(!empty($request->name), function ($query) use ($request) {
                return $query->whereHas('user', function ($query) use ($request) {
                    $query->Where('displayName', 'LIKE', "%{$request->name}%")
                        ->orWhere('username', 'LIKE', "%{$request->name}%");
                });
            })
            ->whereNotNull('created_at')
            ->orderByPreferredStatus();

        $tickets = $presentable->paginate($limit);

        // دریافت تعداد کل رکوردها بدون صفحه‌بندی
        $countAll = $presentable->count();


        $categories = Category::where('type', morphName(Ticket::class))->get();

        $allTicketStatus = TicketStatus::cases();



        return view('admin.ticket.list',
            [
                'categories' => $categories,
                'rows' => $tickets,
                'count' => $countAll,
                'allTicketStatus' => $allTicketStatus,
                'countAll' => $ticketCounts,

            ]);
    }

    public function visit(Request $request)
    {
        return view('admin.ticket.visit',
            [
                "ticketID" => $request->id
            ]);
    }


    public function createTicket(Request $request)
    {
        $validations = [
            'user_id'       => ['required', 'integer', 'exists:users,id'],
            'subject'       => ['required', 'string', 'max:255'],
            'text'          => ['required', 'string'],
            'category_id'   => ['required', 'integer', new CategoryValidation(morphName(Ticket::class))],
            'attachments'   => ['nullable', 'array'],
            'attachments.*' => ['file', 'mimes:png,jpg,pdf,doc,docx,zip,rar,7z,mp3', 'max:10240'],
        ];
        $validator = Validator::make($request->all(), $validations);
        $results   = [];
        if ($validator->fails()) {
            $error          = $validator->messages()->first();
            $results['ok']  = false;
            $results['msg'] = $error;
        } else {
            // Create new ticket
            $ticket          = new Ticket();
            $ticket->user_id = $request->user_id;
            $ticket->subject = strip_tags($request->subject);
            $ticket->status  = 2;
            $ticket->save();
            $ticket->categories()->attach($request->category_id);
            $announcement                 = new Announcement();
            $announcement->title          = $request->get('subject');
            $announcement->description    = $request->get('text');
            $announcement->save();

            TicketSaved::dispatch($ticket, $announcement);

            // Send Message
            $request->request->add(['ticket_id' => $ticket->id]);
            $message = $this->sendMessage($request);
            if ($message['ok']) {
                $results['ok']  = true;
                $results['url'] = route('admin.tickets') . "?id={$ticket->id}";
                $results['msg'] = 'تیکت با موفقیت ایجاد شد';
            } else {
                $ticket->delete();
                $results['msg'] = 'مشکلی در ایجاد تیکت پیش آمد';
            }
        }
        return $results;
    }
    public function messages(Request $request)
    {
        $ticket = Ticket::query()
            ->with(['user', 'categories'])
            ->find($request->ticket_id);
        if (is_null($ticket)) {
            return Redirect::route('admin.tickets');
        }
        $creator = $ticket->user;

        $results = [
            'ok'   => true,
            'info' => [
                'ticket_id' => $ticket->id,
                'subject'   => $ticket->subject,
                'status'    => [
                    'id'   => $ticket->status,
                    'text' => config('app.ticketStatuses')[$ticket->status],
                ],
                'creator' => [
                    'id'          => $creator->id,
                    'username'    => $creator->username,
                    'displayName' => $creator->displayName(),
                    'avatar'      => $creator->avatar(),
                    'url'         => route('users.profile', $creator->username),
                    'is_online'   => $creator->is_online(),
                ],
                'competition' => is_null($competition = $ticket->competition()->first()) ? null : [
                    'id'        => $competition->id,
                    'title'     => $competition->title,
                    'url'       => $competition->url(),
                    'manageUrl' => route('dashboard.competitions.edit', $competition->id),
                ],
                'created_at' => verta($ticket->created_at)->format('Y-n-j H:i'),
            ],
            'messages' => $ticket->messages()->get()->map(function ($message) use ($ticket) {
                $user = $message->user();
                $v    = verta($message->created_at);


                return [
                    'id'        => $message->id,
                    'ticket_id' => $ticket->id,
                    'user'      => [
                        'id'          => $user->id,
                        'displayName' => $user->displayName(false),
                        'avatar'      => $user->avatar(),
                        'url'         => route('users.profile', $user->username),
                    ],
                    'content'    => $message->content,
                    'created_at' => $v->format('Y-n-j H:i'),
                    'timeAgo'    => $v->subDays(1)->formatDifference(verta()),
                ];
            }),
        ];
        return $results;
    }
    public function sendMessage(Request $request)
    {
        $validations = [
            'ticket_id'     => ['required', 'integer', 'exists:tickets,id'],
            'text'          => ['required', 'string', new HTMLContent()],
            'attachments'   => ['nullable', 'array'],
            'attachments.*' => ['file', 'mimes:png,jpg,pdf,doc,docx,zip,rar,7z,mp3', 'max:10240'],
        ];
        $validator = Validator::make($request->all(), $validations);
        $results   = [];
        if ($validator->fails()) {
            $error          = $validator->messages()->first();
            $results['ok']  = false;
            $results['err'] = $error;
        } else {
            $results['ok'] = true;
            $ticket        = Ticket::find($request->ticket_id);
            $user          = auth()->user();

            $content = [
                'text' => nl2br(strip_tags($request->text)),
            ];

            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    if ($file->isValid()) {
                        $photoExt = ['jpg', 'png'];
                        $audioExt = ['mp3'];
                        $fileType = 'document';
                        if (in_array($file->extension(), $photoExt)) {
                            $fileType = 'photo';
                        } elseif (in_array($file->extension(), $audioExt)) {
                            $fileType = 'audio';
                        }
                        $path                     = $file->store('tickets/' . $fileType, 'public');
                        $content['attachments'][] = ['type' => $fileType, 'path' => $path, 'name' => strip_tags(Str::limit($file->getClientOriginalName(), 30))];
                    }
                }
                $content = collect($content)->sortByDesc('type')->toArray();
            }

            $message = $ticket->messages()->create([
                'user_id' => $user->id,
                'content' => $content,
            ]);
            if ($ticket->messages()->count() > 1){
                $announcement                 = new Announcement();
                $announcement->title          = $ticket->subject;
                $announcement->description    = $message->text;
                $announcement->save();
                $notifyUser = true;
                TicketNewMessageAdded::dispatch($ticket, $announcement,$notifyUser);
            }

            $ticket->status = 2;
            $ticket->save();

            $v                 = verta($message->created_at);
            $results['result'] = [
                'id'        => $message->id,
                'ticket_id' => $ticket->id,
                'user'      => [
                    'id'          => $user->id,
                    'displayName' => $user->displayName(false),
                    'avatar'      => $user->avatar(),
                    'url'         => route('users.profile', $user->username),
                ],
                'content'    => $content,
                'created_at' => $v->format('Y-n-j H:i'),
                'timeAgo'    => $v->subDays(1)->formatDifference(verta()),
            ];
        }
        return $results;
    }
    public function deleteMessage(Request $request)
    {
        $validations = [
            'ticket_id'  => ['required', 'integer', 'exists:tickets,id'],
            'message_id' => ['required', 'integer', 'exists:ticket_messages,id'],
        ];
        $validator = Validator::make($request->all(), $validations);
        $results   = [];
        if ($validator->fails()) {
            $error          = $validator->messages()->first();
            $results['ok']  = false;
            $results['msg'] = $error;
        } else {
            $ticket  = Ticket::find($request->ticket_id);
            $message = $ticket->messages()->firstWhere('id', $request->message_id);
            if (!is_null($message)) {
                $message->delete();
                $results['ok']  = true;
                $results['msg'] = 'پیام با موفقیت حذف شد';
            } else {
                $results['ok']  = false;
                $results['msg'] = 'پیام مورد نظر در تیکت وجود ندارد';
            }
        }
        return $results;
    }
    public function editMessage(Request $request)
    {
        $validations = [
            'ticket_id'  => ['required', 'integer', 'exists:tickets,id'],
            'message_id' => ['required', 'integer', 'exists:ticket_messages,id'],
            'text'       => ['required', 'string'],
        ];
        $validator = Validator::make($request->all(), $validations);
        $results   = [];
        if ($validator->fails()) {
            $error          = $validator->messages()->first();
            $results['ok']  = false;
            $results['msg'] = $error;
        } else {
            $ticket  = Ticket::find($request->ticket_id);
            $message = $ticket->messages()->firstWhere('id', $request->message_id);
            if (!is_null($message)) {
                $messageContent         = $message->content;
                $messageContent['text'] = nl2br(strip_tags($request->text));
                $message->content       = $messageContent;
                $message->update();
                $results['ok']     = true;
                $results['msg']    = 'پیام با موفقیت ویرایش شد';
                $results['result'] = $messageContent;
            } else {
                $results['ok']  = false;
                $results['msg'] = 'پیام مورد نظر در تیکت وجود ندارد';
            }
        }
        return $results;
    }
    public function categories()
    {
        $results = [];
        $parents = Category::where('type', morphName(Ticket::class))->whereNotIn('slug', ['report'])->where('parent_id', null)->get();
        foreach ($parents as $parent) {
            $results[] = getChildList($parent->id);
        }
        return view('admin.game_categories', ['results' => $results, 'ajaxUrl' => route('admin.tickets.categories.update')]);
    }
    public function setStatus(Request $request)
    {
        $validations = [
            'ticket_id' => ['required', 'integer', 'exists:tickets,id'],
            'status'    => ['required', 'integer', 'in:3,4'],
        ];
        $validator = Validator::make($request->all(), $validations);
        $results   = [];
        if ($validator->fails()) {
            $error          = $validator->messages()->first();
            $results['ok']  = false;
            $results['msg'] = $error;
        } else {
            $ticket         = Ticket::find($request->ticket_id);
            $ticket->status = $request->status;
            $ticket->update();
            $results['ok']  = true;
            $results['msg'] = "وضعیت تیکت به '" . config('app.ticketStatuses')[$request->status] . "' تغییر یافت";
        }
        return $results;
    }
    public function manageCategories(Request $request): array
    {
        $category = Category::find($request->id);
        if ($request->action == "delete") { // حذف دسته بندی
            if (!is_null(Category::find($request->id))) {
                $childs = getChildList($request->id);
                foreach ($childs as $child) {
                    Category::find($child['id'])->delete();
                }
                return ['ok' => true];
            }
        } elseif ($request->action == "update" or $request->action == "create") { // ویرایش و ساخت دسته بندی جدید
            if ($request->action == "update") {
                $category            = Category::find($request->id);
                $validations['slug'] = ['required', 'max:255', 'min:1'];
            } else {
                $category            = new Category();
                $category->type      = morphName(Ticket::class);
                $validations['slug'] = ['required', 'max:255', 'min:1'];
                //Unique Validation
                $notUnique = !is_null(Category::where('slug', slugify($request->slug))->firstWhere('type', $category->type));
                if ($notUnique) {
                    return [
                        'ok'  => false,
                        'err' => ['slug' => ['نامک وارد شده تکراری است']],
                    ];
                }
            }
            $category->slug = $request->slug = slugify($request->slug);

            $category->name      = $request->name;
            $validations['name'] = ['required', 'max:255', 'min:1'];

            if ($request->parent_id > 0 && !is_null(Category::find($request->parent_id))) {
                $category->parent_id      = $request->parent_id;
                $validations['parent_id'] = ['required', 'min:1'];
            } else {
                $category->parent_id = null;
            }

            $category->description      = $request->description;
            $validations['description'] = ['max:255'];

            $validator = Validator::make($request->all(), $validations);
            if ($validator->fails()) {
                $errors = $validator->messages();
                return [
                    'ok'  => false,
                    'err' => $errors,
                ];
            } else {
                $category->save();
                return ['ok' => true];
            }
        } elseif ($request->action == 'relist') { //Listing Categories
            $results = [];
            $parents = Category::where('type', morphName(Ticket::class))->where('parent_id', null)->get();
            foreach ($parents as $parent) {
                $results[] = getChildList($parent->id);
            }
            return ['ok' => true, 'result' => $results];
        }
        return ['ok' => false];
    }


    public function tickets(Request $request)
    {
        $validations = [
            'limit'       => ['nullable', 'integer', 'max:50'],
            'page'        => ['nullable', 'integer'],
            'category_id' => ['nullable', 'integer', new CategoryValidation(morphName(Ticket::class))],
            'search'      => ['nullable', 'string'],
        ];
        $validator = Validator::make($request->all(), $validations);
        $results   = [];
        if ($validator->fails()) {
            $error          = $validator->messages()->first();
            $results['ok']  = false;
            $results['err'] = $error;
        } else {
            $limit  = is_null($request->limit) ? config('app.admin.pagination_limit') : $request->limit;
            $page   = is_null($request->page) ? 1 : $request->page;
            $offset = ($page - 1) * $limit;
            if (is_null($request->category_id)) {
                $presentable = Ticket::orderByRaw('tickets.status = 3 DESC,tickets.status = 1 DESC,tickets.created_at DESC,tickets.updated_at DESC');
            }
            else {
                $presentable = Category::find($request->category_id)->tickets()->orderByRaw('tickets.status = 3 DESC,tickets.status = 1 DESC,tickets.created_at DESC,tickets.updated_at DESC');
            }

            //Search Query
            if (!is_null($request->search)) {
                $presentable->where(function ($query) use ($request) {
                    $query->where('subject', 'LIKE', "%$request->search%")
                        ->orWhere('user_id', 'LIKE', "%$request->search%");
                });
            }

            $countAll = $presentable->count();

            $tickets = $presentable->orderBy('status', 'asc')
                ->skip($offset)
                ->take($limit)
                ->get();

            $results['countAll']    = $countAll;
            $results['limit']       = $limit;
            $results['countResult'] = $tickets->count();
            $results['tickets']     = $tickets->map(function ($ticket) {
                return [
                    'id'         => $ticket->id,
                    'subject'    => $ticket->subject,
                    'department' => is_null($department = $ticket->categories()->first()) ? 'بدون دسته بندی' : $department->name,
                    'status'     => [
                        'id'   => $ticket->status,
                        'text' => config('app.ticketStatuses')[$ticket->status],
                    ],
                    'creator' => [
                        'id'          => $ticket->user()->id,
                        'username'    => $ticket->user()->username,
                        'displayName' => $ticket->user()->displayName(false),
                        'avatar'      => $ticket->user()->avatar(),
                    ],
                    'updated_at' => verta($ticket->updated_at)->format('Y-n-j H:i'),
                ];
            });
        }
        return $results;
    }


}
