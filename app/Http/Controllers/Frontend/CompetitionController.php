<?php

namespace App\Http\Controllers\Frontend;

use App\Competition\Commands\CommandHandler;
use App\Competition\CompetitionLogLinkNormalizer;
use App\Enums\CompetitionLogStatus;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Competition\Competition;
use App\Models\Console;
use App\Models\Game;
use App\Models\Options;
use App\Models\User;
use App\Rules\api\CategoryValidation;
use App\Services\CompetitionService;
use App\Traits\RegistersViews;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Validator;

class CompetitionController extends Controller
{
    use RegistersViews;
    public const GALLERY_PER_PAGE       = 7;
    public const LOG_PER_PAGE           = 15;
    public const ANNOUNCEMENTS_PER_PAGE = 6;
    public const COMMENTS_PER_PAGE      = 10;
    private $postPerPage;
    /**
     * @var mixed
     */
    private CompetitionService $competitionService;
    private CommandHandler $commandHandler;

    public function __construct(CompetitionService $competitionService)
    {
        $this->postPerPage        = config('app.theme.competitions.postPerPage');
        $this->competitionService = $competitionService;

        // استفاده از CommandHandler برای FrontendCommands
        $this->commandHandler = App::make('FrontendCommands');
    }

    public function index(Request $request)
    {
        $presentable = Competition::where(['publish' => '1', 'is_public' => '1'])
            ->orderBy('created_at', 'DESC');

        //Search Query
        if ($request->filled('s')) {
            $search = $request->get('s');
            $presentable->where(function ($query) use ($search) {
                $query->where('title', 'LIKE', "%$search%")
                    ->orWhere('slug', 'LIKE', "%$search%")
                    ->orWhere('content', 'LIKE', "%$search%");
            });
        }

        //Game ID
        if ($request->filled('game_id')) {
            $game_id = $request->get('game_id');
            $presentable->where(['game_id' => $game_id]);
        }

        $competitions = $presentable->take($this->postPerPage)->get();
        $countAll     = $presentable->count();
        $hasMore      = ($countAll > $this->postPerPage);
        $games        = Game::where(['publish' => '1'])->get();
        $categories   = Category::where(['type' => morphName(Game::class)])->get();
        $priceRange   = collect(['min' => $presentable->min('entry_price'), 'max' => $presentable->max('entry_price')]);
        $consoles     = Console::all();
        return view('frontend.competitions', [
            'countAll'     => $countAll,
            'hasMore'      => $hasMore,
            'priceRange'   => $priceRange,
            'consoles'     => $consoles,
            'competitions' => $competitions,
            'games'        => $games,
            'categories'   => $categories,
        ]);
    }

    //Search And Pagination Ajax
    public function ajaxSearch(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'page'         => ['nullable', 'integer', 'min:1'],
            'game_id'      => ['nullable', 'integer'],
            'type'         => ['nullable', 'integer'],
            'category_id'  => ['nullable', 'integer'],
            'priceRange'   => ['nullable', 'array', 'size:2'],
            'priceRange.*' => ['nullable', 'integer'],
            'console_id'   => ['nullable', 'integer'],
            'status'       => ['nullable', 'integer'],
            's'            => ['nullable', 'string'],
        ]);
        $results = [];
        if ($validator->fails()) {
            $results['ok']  = false;
            $results['err'] = $validator->messages()->first();
        } else {
            // Get Data And Paginate
            $page        = $request->filled('page') ? $request->get('page') : 1;
            $offset      = ($page * $this->postPerPage) - $this->postPerPage;
            $showedItems = $page * $this->postPerPage;

            //Console ID
            if ($request->get('console_id', 0 ) > 0 ) {
                $presentable = Console::find($request->get('console_id'))->competitions();
            } else {
                $presentable = Competition::where(['publish' => '1', 'is_public' => '1'])->orderBy('created_at', 'DESC');
            }

            //Game ID
            if ($request->get('game_id', 0 ) > 0 ) {
                $presentable->where(['game_id' => $request->get('game_id')]);
            }

            //Competitions Type
            if ($request->get('type', 0 ) > 0 ) {
                $presentable->where(['type' => $request->get('type')]);
            }

            //Category ID
            if ($request->get('category_id', 0 ) > 0 ) {
                $games       = Category::find($request->get('category_id'))->games()->get()->pluck('id');
                $presentable = $presentable->whereIn('game_id', $games);
            }

            //Price Range
            if ($request->filled('priceRange')) {
                $presentable->whereBetween('entry_price', $request->get('priceRange'));
            }

            //Console ID
            if ($request->filled('console_id')) {
                $presentable->with('consoles');
            }

            //Status ID
            if ($request->filled('status')) {
                $presentable->where(['status' => $request->get('status')]);
            }

            //Search Query
            if ($request->filled('s')) {
                $search = $request->get('s');
                $presentable->where(function ($query) use ($search) {
                    $query->where('title', 'LIKE', "%$search%")
                        ->orWhere('slug', 'LIKE', "%$search%")
                        ->orWhere('content', 'LIKE', "%$search%");
                });
            }

            $countAll = $presentable->count();

            $results['ok']       = true;
            $results['countAll'] = $countAll;
            $results['hasMore']  = ($countAll > $showedItems);
            $results['page']     = $page;
            $results['type']     = morphName(Competition::class);
            $results['items']    = $presentable->skip($offset)->take($this->postPerPage)->get()->map(function ($item) {
                /** @var Competition $item */
                $thumbnail =$item->thumbnail('sm-thumb');

                $data = [
                    'id'        => $item->id,
                    'title'     => $item->title,
                    'url'       => $item->url(),
                    'thumbnail' => $thumbnail,
                    'creator'   => array(
                        'displayName' => $item->creator()->displayName(),
                        'avatar'      => $item->creator()->avatar(),
                        'url'         => $item->creator()->url(),
                        'proIcon'         => $item->creator()->addProIcon(),
                    ),
                    'game' => [
                        'name' => $item->game()->name(),
                        'url'  => $item->game()->url(),
                    ],
                    'level'             => $item->level(),
                    'type'              => $item->type()->get('name'),
                    'startAt'           => verta($item->start_at)->format('Y.n.j'),
                    'capacity'          => $item->capacity,
                    'remainingCapacity' => $item->remainingCapacity(),
                    'status'     => $item->status()['name'],
                    'statusCode' => (int)$item->status,
                    'canRegister' => ($item->status == 1 && !$item->registrationDeadlinePassed() && $item->remainingCapacity() > 0),
                    'prize'             => $item->allPrizes(),
                    'entry_price'       => (int)$item->entry_price,
                    'follow'            => (auth()->check() && !is_null($item->likes()->firstWhere(['user_id' => auth()->id(), 'action' => 'follow']))),
                    'is_online'         => $item->is_online,
                ];
                if ($item->is_online) {
                    $data['province'] = $item->province()->name ?? '';
                    $data['city']     = $item->city()->name     ?? '';
                } else {
                    $data['province'] = $item->province()->name;
                    $data['address']  = $item->address;
                }
                return $data;
            });
        }
        return $results;
    }

    private function getCompetition($whereQuery)
    {
        return  $this->competitionService->getCompetition($whereQuery);
    }

    //iframe tournament
    public function iframe($id)
    {
        $competition  = $this->getCompetition(['id' => $id]);
        $iframeStrategy = $this->competitionService->getStrategy($competition->type);
        $participants = $competition->participants()->orderBy('placement', 'ASC')->get();
        $matches      = $competition->matches()->orderBy('step', 'asc')->orderBy('created_at', 'asc')->with(['host', 'guest'])->get();
        return view('frontend.iframe-tournament', [
            'competition'   => $competition,
            'rankedParticipantIds' => $iframeStrategy->getRankedParticipantIds($competition),
            'creator'       => $competition->creator(),
            'game'          => $competition->game(),
            'matches'       => $matches,
            'consoles'      => $competition->consoles()->get(),
            'categories'    => $competition->categories()->get(),
            'supportPhones' => $competition->supportPhones()->get(),
            'supportEmails' => $competition->supportEmails()->get(),
            'rules'         => $competition->rules(),
            'participants'  => $participants,
            'medals'        => $competition->medals()->with('participant.participant')->get()->sortBy(fn($m) => $m->participant->placement ?? PHP_INT_MAX)->values(),
            'gallery'       => array_merge(
                $this->galleryHandler($competition),
                [
                'pagination' => [
                    'perPage'  => self::GALLERY_PER_PAGE,
                    'countAll' => $competition->gallery()->count(),
                ],
            ]
            ),
            'logs' => array_merge($this->logsHandler($competition), [
                'pagination' => [
                    'perPage'  => self::LOG_PER_PAGE,
                    'countAll' => $competition->logs()->count(),
                ],
            ]),
            'announcements' => array_merge($this->announcementsHandler($competition), [
                'pagination' => [
                    'perPage'  => self::ANNOUNCEMENTS_PER_PAGE,
                    'countAll' => $competition->announcements()->count(),
                ],
            ]),
            'comments' => $this->commentsHandler($competition),
        ]);
    }

    //get tournament by slug
    public function single($slug)
    {
        /** @var Competition $competition */
        $competition = $this->getCompetition(['slug' => $slug]);
        $this->registerView($competition);
//        $competition->loadCount('views');


        $likes = $competition->likes->count();

        //get Suggested Competitions
        $suggestions = $competition->suggestions();

        $matches = $competition->matches()
            ->when($competition->HasStepAble(), function ($query) {
                return $query->orderBy('step', 'asc');
            })
            ->orderBy('created_at', 'asc')
            ->with(['host', 'guest'])
            ->get();

        $announcements = Announcement::where("competition_id", $competition->id)->get();


        $edit_route = $this->creatEditRoute($competition);


        $strategy = $this->competitionService->getStrategy($competition->type);

        $BracketTabView = $this->competitionService->generateBracketTabView($competition, $strategy, $matches, []);


        $ResultTabView = $this->competitionService->generateResultTabView($competition, $strategy, $matches, []);

        $rankingTabView = $this->competitionService->generateRankingTabView($competition, $strategy, $matches, []);



        $commentsActivate = Options::firstWhere('key', 'commentsActivate');
        $user = auth()->user();
        $giftWallet = $userWallet = 0;
        if($user){
            [$userWallet ,$giftWallet ] =   $this->getTotalWalletsBalance($user);

        }
        $walletBalance =    $giftWallet +$userWallet ;

        $rankedParticipantIds = $strategy->getRankedParticipantIds($competition);

        return view('frontend.single-tournament', [
            'competition'     => $competition,
            'rankedParticipantIds' => $rankedParticipantIds,
            'banner'          => $competition->banner(),
            'creator'         => $competition->creator(),
            'game'            => $competition->game(),
            'userWallet'   => $userWallet,
            'walletBalance'   => $walletBalance,
            'giftWallet'   => $giftWallet,
            'canPayedWithWallet'   => $this->canPayedWithWallet($competition, $walletBalance, $userWallet),
            'edit_route'      => $edit_route,
            'likes'           => $likes,
            'matches'         => $matches,
            'consoles'        => $competition->consoles()->get(),
            'categories'      => $competition->categories()->get(),
            'supportPhones'   => $competition->supportPhones()->get(),
            'supportEmails'   => $competition->supportEmails()->get(),
            'suggestions'     => $suggestions,
            'rules'           => $competition->rules(),
           'commentsActivate' => $commentsActivate->value,
           // 'medals' => $competition->medals()->with('participant.participant')->get()->sortBy("participant.placement"),
            'gallery' => array_merge($this->galleryHandler($competition), [
                'pagination' => [
                    'perPage'  => self::GALLERY_PER_PAGE,
                    'countAll' => $competition->gallery()->count(),
                ],
            ]),
            'logs' => array_merge($this->logsHandler($competition), [
                'pagination' => [
                    'perPage'  => self::LOG_PER_PAGE,
                    'countAll' => $competition->logs()->count(),
                ],
            ]),
            'announcements'  => $announcements,
          //  'comments'       => $this->commentsHandler($competition),
            'bracketTabView' => $BracketTabView,
            'resultTabView'  => $ResultTabView,
            'rankingTabView' => $rankingTabView,

        ]);
    }

    public function actionHandler($id, Request $request)
    {
        $competition = $this->competitionService->getCompetition(['id' => $id]);
        $action      = $request->get('action');

        try {
            return $this->commandHandler->handle($action, $competition);
        } catch (Exception $exception) {
            return [
                'ok'  => false,
                'msg' => $exception->getMessage(),
            ];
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
                'content' => CompetitionLogLinkNormalizer::normalize(@$item->data),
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


    private function creatEditRoute(Competition $competition)
    {
        $edit_route = "";
        if (
            auth()->id() == $competition->user_id
            || isAdmin()
        ) {
            $edit_route = route('dashboard.competitions.edit', $competition->id);
        }
        return  $edit_route;
    }

    private function getTotalWalletsBalance(User $user){

        $GiftWallet = $user->getGiftWallet();
        $userWallet = $user->wallet;
        return  [$userWallet ,$GiftWallet ] ;

    }
    private function canPayedWithWallet(Competition $competition, $walletBalance, int $userWallet = 0): bool
    {
        // Full wallet payment OR combined (user has some main wallet balance)
        return $walletBalance >= $competition->price() || $userWallet > 0;
    }
}
