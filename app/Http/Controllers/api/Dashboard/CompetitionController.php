<?php

namespace App\Http\Controllers\api\Dashboard;

use App\Competition\Commands\CommandHandler;
use App\Enums\CompetitionLogStatus;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Competition\Competition;
use App\Models\Console;
use App\Models\Game;
use App\Models\Tag;
use App\Rules\api\CategoryValidation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Services\CompetitionService;
use App\Models\User;


class CompetitionController extends Controller
{
    public const COMPETITION_PER_PAGE = 10;
    public const GALLERY_PER_PAGE       = 7;
    public const LOG_PER_PAGE           = 15;
    public const ANNOUNCEMENTS_PER_PAGE = 6;
    public const COMMENTS_PER_PAGE      = 10;

    private User $user;
    protected CommandHandler $commandHandler;
    protected CompetitionService $competitionService;


    public function __construct(CompetitionService $competitionService)
    {
        $this->middleware(function ($request, $next) {
            $this->user = Auth::user();
            return $next($request);
        });
        $this->competitionService = $competitionService;
        $this->commandHandler = App::make('FrontendCommands');


    }
    public function index(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'page' => ['nullable', 'integer', 'min:1'],
            's'    => ['nullable', 'string'],
        ]);
        $result = [];
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // نمایش اخرین خطا
        } else {
            $result['currentPage'] = $page = $request->has('page') ? (int)$request->get('page') : 1;
            $result['perPage']     = self::COMPETITION_PER_PAGE;
            $skip                  = ($page * self::COMPETITION_PER_PAGE) - self::COMPETITION_PER_PAGE;

            //admin
            if ($this->user->type == '1') {
                $competitions = Competition::latest();
            } else {
                $competitions = $this->user->competitions()->latest();
            }

            //Search
            if ($request->has('s')) {
                $search = $request->get('s');
                $competitions->where(function ($query) use ($search) {
                    $query->where('id', 'LIKE', "%$search%")
                        ->orWhere('title', 'LIKE', "%$search%")
                        ->orWhere('slug', 'LIKE', "%$search%");
                });
            }
            $status = (int)$request->get('status') ?? 0;
            if ($status) {
                if ($status == 6) {
                    $competitions->when($status > 0, function ($query) {
                        return $query->where('publish', 0);
                    });
                } else {
                    $competitions->when($status > 0, function ($query) use ($status) {
                        return $query->where('status', $status);
                    });
                }
            }



            $result['countAll'] = $competitions->count();

            $result['competitions'] = $competitions->skip($skip)->take(self::COMPETITION_PER_PAGE)->get()->map(function ($competition) {
                $game   = $competition->game();
                $status = $competition->status;
                if ($competition->publish == 0 and $status != 5) {
                    $status = 6;
                }
                $allPrizes = $competition->allPrizes() == 0 ? "ندارد" : $competition->allPrizes();


                return [
                    'id'        => $competition->id,
                    'title'     => $competition->title,
                    'url'       => route('api.competitions.show', $competition->slug),
                    'allPrizes' => $allPrizes,
                    'game'      => [
                        'name' => $game->name(),
                        'url'  => route('api.games.show', $game->slug),
                    ],
                    'type'      => $competition->type()->get('name'),
                    'capacity'  => $competition->capacity,
                    'filled'    => $competition->filledCapacity(),
                    'createdAt' => verta($competition->created_at)->format('H:i Y.n.j'),
                    'status'    => config("app.competitionStatuses.{$status}"),
                ];
            });
        }

        return $result;
    }

    public function show($slug)
    {
        /** @var Competition $competition */
        $competition = Competition::firstWhere(['slug' => $slug]);

        if (!$competition) {
            return response()->json([
                'ok'  => false,
                'msg' => 'Competition not found'
            ], 404);
        }

        $game   = $competition->game();
        $status = $competition->status;
        if ($competition->publish == 0 && $status != 5) {
            $status = 6;
        }
        $allPrizes = $competition->allPrizes() == 0 ? "ندارد" : $competition->allPrizes();

        return [
            'id'        => $competition->id,
            'title'     => $competition->title,
            'url'       => route('api.competitions.show', $competition->slug),
            'allPrizes' => $allPrizes,
            'game'      => [
                'name' => $game->name(),
                'url'  => route('api.games.show', $game->slug),
            ],
            'type'      => $competition->type()->get('name'),
            'capacity'  => $competition->capacity,
            'filled'    => $competition->filledCapacity(),
            'createdAt' => verta($competition->created_at)->format('H:i Y.n.j'),
            'status'    => config("app.competitionStatuses.{$status}"),

            // Extra details that index() doesn’t return but we want in show()
            'likes'         => $competition->likes->count(),
            'announcements' => Announcement::where("competition_id", $competition->id)->latest()->get(),
            'matches'       => $competition->matches()
                ->when($competition->HasStepAble(), function ($query) {
                    return $query->orderBy('step', 'asc');
                })
                ->orderBy('created_at', 'asc')
                ->with(['host', 'guest'])
                ->get()
                ->each(fn ($match) => $this->hidePrivateParticipantData($match)),
            'suggestions'   => $competition->suggestions(),
            'consoles'      => $competition->consoles()->get(),
            'categories'    => $competition->categories()->get(),
            'supportPhones' => $competition->supportPhones()->get(),
            'supportEmails' => $competition->supportEmails()->get(),
            'rules'         => $competition->rules(),
            'gallery'       => array_merge($this->galleryHandler($competition), [
                'pagination' => [
                    'perPage'  => self::GALLERY_PER_PAGE,
                    'countAll' => $competition->gallery()->count(),
                ],
            ]),
            'logs'          => array_merge($this->logsHandler($competition), [
                'pagination' => [
                    'perPage'  => self::LOG_PER_PAGE,
                    'countAll' => $competition->logs()->count(),
                ],
            ]),
        ];
    }


    /** A match is public: its players must be serialized without contact, wallet or identity fields. */
    private function hidePrivateParticipantData($match): void
    {
        foreach (['host', 'guest'] as $side) {
            $participant = $match->relationLoaded($side) ? optional($match->getRelation($side))->participant : null;
            if ($participant instanceof \App\Models\User) {
                $participant->setVisible(['id', 'username', 'displayName']);
            }
        }
    }

    private function logsHandler($competition, $request = null)
    {
        $page = !is_null($request) && $request->filled('page') ? (int)$request->get('page') : 1;

        $perPage = self::LOG_PER_PAGE;
        $skip    = $page * $perPage - $perPage;
        $results = ['ok' => true];


        $results['data'] = $competition->logs()->orderByDesc('created_at')->skip($skip)->take($perPage)->get()->map(function ($item) {
            return [
                'id'      => $item->id,
                'title'   => CompetitionLogStatus::getStatusName($item->type),
                'content' => @$item->data,
                //'photo' => is_null(@$item->data['photo'])?null:asset(@$item->data['photo']),
                'time' => verta($item->created_at)->formatDifference(),
            ];
        })->toArray();
        return $results;
    }
    private function galleryHandler($competition, $request = null)
    {
        return $this->commandHandler->handle("gallery", $competition);
    }
    private function announcementsHandler($competition, $request = null)
    {
        return $this->commandHandler->handle("AnnouncementsCommand", $competition);
    }
    private function commentsHandler($competition, $request = null)
    {
        return $this->commandHandler->handle("comments", $competition);
    }

}
