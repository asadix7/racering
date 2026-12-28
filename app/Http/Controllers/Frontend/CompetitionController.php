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
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Blade;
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

    public const LIST_PER_PAGE = 16;

    public function index(Request $request)
    {
        $page         = max(1, (int) $request->get('page', 1));
        $presentable  = $this->listQuery($request);
        $countAll     = (clone $presentable)->count();
        $competitions = $presentable->skip(($page - 1) * self::LIST_PER_PAGE)->take(self::LIST_PER_PAGE)->get();
        // entry_price is a string column, so min/max and the range filter must compare it numerically
        $baseQuery    = Competition::visible()->where('is_public', '1')
            ->selectRaw('MIN(CAST(entry_price AS UNSIGNED)) AS min_price, MAX(CAST(entry_price AS UNSIGNED)) AS max_price')
            ->first();

        return view('frontend.competitions', [
            'countAll'     => $countAll,
            'paginator'    => $this->listPaginator($countAll, $page),
            'priceRange'   => collect(['min' => $baseQuery->min_price, 'max' => $baseQuery->max_price]),
            'consoles'     => Console::all(),
            'competitions' => $competitions,
            'games'        => Game::where(['publish' => '1'])->get(),
            'categories'   => Category::where(['type' => morphName(Game::class)])->get(),
        ]);
    }

    //Search And Pagination Ajax
    public function ajaxSearch(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'page'         => ['nullable', 'integer', 'min:1'],
            'game_id'      => ['nullable', 'integer'],
            'is_team'      => ['nullable', 'in:0,1'],
            'type'         => ['nullable', 'integer'],
            'category_id'  => ['nullable', 'integer'],
            'priceRange'   => ['nullable', 'array', 'size:2'],
            'priceRange.*' => ['nullable', 'integer'],
            'console_id'   => ['nullable', 'integer'],
            'status'       => ['nullable', 'integer'],
            's'            => ['nullable', 'string'],
        ]);
        if ($validator->fails()) {
            return ['ok' => false, 'err' => $validator->messages()->first()];
        }

        $page        = max(1, (int) $request->get('page', 1));
        $presentable = $this->listQuery($request);
        $countAll    = (clone $presentable)->count();

        return [
            'ok'         => true,
            'countAll'   => $countAll,
            'html'       => view('frontend.partials.tournament-cards', [
                'competitions' => $presentable->skip(($page - 1) * self::LIST_PER_PAGE)->take(self::LIST_PER_PAGE)->get(),
            ])->render(),
            'pagination' => Blade::render('<x-pagination :paginator="$paginator" compact />', ['paginator' => $this->listPaginator($countAll, $page)]),
        ];
    }

    private function listPaginator(int $total, int $page): LengthAwarePaginator
    {
        return new LengthAwarePaginator([], $total, self::LIST_PER_PAGE, $page, ['path' => route('competitions'), 'query' => request()->only(['is_team','game_id','type','category_id','console_id','status','s','priceRange'])]);
    }

    // Shared by the page load and the ajax filter so a reloaded URL shows the same list
    private function listQuery(Request $request)
    {
        //Console ID
        if ($request->get('console_id', 0) > 0) {
            $presentable = Console::findOrFail($request->get('console_id'))->competitions()->visible()->where('competitions.is_public', '1');
        } else {
            $presentable = Competition::visible()->where('is_public', '1')->orderBy('created_at', 'DESC');
        }

        if (in_array($request->input('is_team'), ['0', '1', 0, 1], true)) {
            $presentable->where('competitions.is_team', (int) $request->input('is_team'));
        }

        if ($request->get('game_id', 0) > 0) {
            $presentable->where(['game_id' => $request->get('game_id')]);
        }

        if ($request->get('type', 0) > 0) {
            $presentable->where(['type' => $request->get('type')]);
        }

        if ($request->get('category_id', 0) > 0) {
            $games       = Category::find($request->get('category_id'))->games()->get()->pluck('id');
            $presentable = $presentable->whereIn('game_id', $games);
        }

        if (is_array($request->get('priceRange')) && count($request->get('priceRange')) === 2) {
            $presentable->whereRaw('CAST(entry_price AS UNSIGNED) BETWEEN ? AND ?', array_map('intval', array_values($request->get('priceRange'))));
        }

        if ($request->get('status', -1) > 0) {
            $presentable->where(['status' => $request->get('status')]);
        }

        if ($request->filled('s')) {
            $search = $request->get('s');
            $presentable->where(function ($query) use ($search) {
                $query->where('title', 'LIKE', "%$search%")
                    ->orWhere('slug', 'LIKE', "%$search%")
                    ->orWhere('content', 'LIKE', "%$search%");
            });
        }

        return $presentable->withCount([
            'likes as followers_count' => fn ($query) => $query->where('action', 'follow'),
        ]);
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

        $announcements = Announcement::where("competition_id", $competition->id)->latest()->get();


        $edit_route = $this->creatEditRoute($competition);


        $strategy = $this->competitionService->getStrategy($competition->type);

        $BracketTabView = $this->competitionService->generateBracketTabView($competition, $strategy, $matches, []);


        $ResultTabView = $this->competitionService->generateResultTabView($competition, $strategy, $matches, []);

        $rankingTabView = $this->competitionService->generateRankingTabView($competition, $strategy, $matches, []);



        $commentsActivate = Options::firstWhere('key', 'commentsActivate');
        $user = auth()->user();
        $giftWallet = $userWallet = 0;
        $needsGameIdView = false;
        $needsNameView = false;
        $mapLat = 35.6892;
        $mapLng = 51.3890;
        if($user){
            [$userWallet ,$giftWallet ] =   $this->getTotalWalletsBalance($user);
            $needsGameIdView = $user->dontHaveGameAccount($competition);
            $needsNameView = !filled($user->displayName) || $user->displayName == 'کاربرمهمان';

        }
        if (!$competition->is_online) {
            $location = $competition->getLocation();
            $mapLat = !empty($location['latitude']) ? $location['latitude'] : $mapLat;
            $mapLng = !empty($location['longitude']) ? $location['longitude'] : $mapLng;
        }
        $walletBalance =    $giftWallet +$userWallet ;
        // the most gift money this user can put on a ticket of this competition
        $giftRestriction = null;
        $usableGift = $user ? $user->usableGiftAmount($competition, PHP_INT_MAX, $giftRestriction) : 0;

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
            'usableGift'   => $usableGift,
            'giftRestriction' => $giftRestriction,
            'needsGameIdView' => $needsGameIdView,
            'needsNameView' => $needsNameView,
            'mapLat' => $mapLat,
            'mapLng' => $mapLng,
            'canPayedWithWallet'   => $this->canPayedWithWallet($competition, (int) $userWallet + $usableGift),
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

    // Legacy lowercase short links such as /t/at1239 should render the
    // tournament directly instead of being treated as a slug.
    // The auto-generated slug ("AT" . (last id + 1)) can differ from the real id
    // (e.g. slug at1446 but id 1447), so an exact slug match wins over the id lookup.
    public function singleById($id)
    {
        $bySlug = Competition::whereRaw('LOWER(slug) = ?', ["at{$id}"])->first();
        $competition = $bySlug ?: $this->getCompetition(['id' => $id]);

        return $this->single($competition->slug);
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

    /**
     * Pre-check of a platform ID typed in the registration popup (duplicate / empty).
     */
    public function checkPlatformId($id, Request $request)
    {
        $user = auth()->user();
        $competition = $this->competitionService->getCompetition(['id' => $id]);
        $platformId = trim((string) $request->get('platformId'));

        if (!$user) {
            return ['ok' => false, 'msg' => 'لطفا به حساب کاربری خود وارد شوید'];
        }
        if ($competition->is_team) {
            return ['ok' => false, 'msg' => 'ثبت‌نام تیمی از پنل تیم‌ها انجام می‌شود'];
        }
        if ($competition->is_fake) {
            return ['ok' => false, 'msg' => 'این مسابقه غیررسمی است و امکان ثبت‌نام ندارد'];
        }
        if ($platformId === '' || mb_strlen($platformId) < 3 || mb_strlen($platformId) > 64) {
            return ['ok' => false, 'msg' => 'آی‌دی واردشده معتبر نیست'];
        }
        if (\App\Models\UserProfileGame::isTakenByAnother($platformId, $competition->consoles()->pluck('consoles.id'), $user->id)) {
            return ['ok' => false, 'msg' => 'این آی‌دی قبلاً توسط کاربر دیگری ثبت شده است'];
        }
        return ['ok' => true];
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
        if (auth()->check() && $competition->caneEdit()) {
            $edit_route = route('dashboard.competitions.edit', $competition->id);
        }
        return  $edit_route;
    }

    private function getTotalWalletsBalance(User $user){

        $GiftWallet = $user->getGiftWallet();
        $userWallet = $user->wallet;
        return  [$userWallet ,$GiftWallet ] ;

    }
    private function canPayedWithWallet(Competition $competition, int $spendable): bool
    {
        // Full wallet payment OR combined (any spendable wallet / gift money)
        return $spendable >= $competition->price() || $spendable > 0;
    }
}
