<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\CompetitionAdminPermission;
use App\Competition\Commands\CommandHandler;
use App\Competition\Commands\Traits\CompetitionCrudTrait;
use App\Competition\Traits\Match\GroupRanking;
use App\Enums\CompetitionTypes;
use App\Events\Competition\AnnouncementCompetitionEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\PrepayCompetitionRequest;
use App\Http\Requests\StoreCompetitionRequest;
use App\Models\Announcement;
use App\Models\Competition\Competition;
use App\Models\FakeMatch;
use App\Models\Game;
use App\Models\Options;
use App\Models\Participant;
use App\Models\User;
use App\Rules\HTMLContent;
use App\Services\Competition\CompetitionApprovalService;
use App\Services\CompetitionService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CompetitionController extends Controller
{
    use CompetitionCrudTrait;
    use GroupRanking;
    public const COMPETITION_PER_PAGE = 10;
    //Settings
    public const MAX_NUMBERS_OF_AWARDS = 20;
    public const MAX_CAPACITY          = 128;

    public const MAX_ENTRY_PRICE = 200000;

    public const MAX_RETRIES = 3;

    public const DRAFT_COMPETITION_STATUS = 6;
    public const PREPAY_CACHE_PREFIX      = 'competition_prepay:';
    public const PREPAY_ORDER_PREFIX      = 'competition_prepay:';
    public const MIN_RETRY_PRICE          = 1000;
    public const MAX_RETRY_PRICE          = 100000;

    /**
     * @var
     * @description Get Authenticated User
     */
private User $user;
protected CommandHandler $commandHandler;
protected CompetitionService $competitionService;
protected Options $options;


    public function __construct(CompetitionService $competitionService, Options $options, CommandHandler $commandHandler)
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $this->user = Auth::user();
            return $next($request);
        });
        $this->commandHandler     = $commandHandler;
        $this->competitionService = $competitionService;
        $this->options= $options;
    }


    public function myCompetitions()
    {
        return view('frontend.dashboard.myCompetitions', [
            'user' => $this->user,
        ]);
    }

    /**
     * @param Request $request
     * @return array
     * @description get created tournament's list API
     */
    public function ajaxCompetitions(Request $request): array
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

            //if adm//if adminin
            if ($this->user->type == '1') {
                $competitions = Competition::latest();
            } else {
                $competitions = $this->managedCompetitions()->latest();
            }

            //Search
            if ($request->has('s')) {
                $search = $request->get('s');
                $competitions->where(function ($query) use ($search) {
                    $query->where('id', 'LIKE', "%$search%")
                        ->orWhere('title', 'LIKE', "%$search%")
                        ->orWhere('slug', 'LIKE', "%$search%")
                        ->orWhereHas('gameRelation', function ($gameQuery) use ($search) {
                            $gameQuery->where('name', 'LIKE', "%$search%")
                                ->orWhere('faName', 'LIKE', "%$search%");
                        });
                });
            }
            $status = (int)$request->get('status') ?? 0;
            if ($status) {
                if ($status == 6) {
                    $competitions->when($status > 0, function ($query) {
                        return $query->where('publish', 0)->where('status', '!=', 5);
                    });
                } else {
                    $competitions->when($status > 0, function ($query) use ($status) {
                        // unpublished ones are drafts, whatever status is stored (canceled excluded)
                        if ($status != 5) {
                            $query->where('publish', 1);
                        }
                        return $query->where('status', $status);
                    });
                }
            }



            // فیلتر وضعیت تایید مدیریت (0 در انتظار بررسی، 1 تایید شده، 2 رد شده)
            $approval = $request->get('approval');
            if (in_array((string) $approval, ['0', '1', '2'], true)) {
                $competitions->where('publish', 1)->where('approval_status', (int) $approval);
            }

            $result['countAll'] = $competitions->count();

            // Header stats (unfiltered, scoped to the same owner)
            $statsQuery = $this->user->type == '1' ? Competition::query() : $this->managedCompetitions();
            $result['stats'] = [
                'total'     => (clone $statsQuery)->count(),
                'canceled'  => (clone $statsQuery)->where('status', 5)->count(),
                'finished'  => (clone $statsQuery)->where('status', 4)->count(),
                'waiting'   => (clone $statsQuery)->where('publish', 1)->where('status', 1)->count(),
                'active'    => (clone $statsQuery)->where('publish', 1)->whereIn('status', [2, 3])->count(),
            ];

            $result['competitions'] = $competitions->with('pendingRevision')->skip($skip)->take(self::COMPETITION_PER_PAGE)->get()->map(function ($competition) {
                $game   = $competition->game();
                $allPrizes = $competition->allPrizes() == 0 ? "ندارد" : $competition->allPrizes();


                return [
                    'id'        => $competition->id,
                    'title'     => $competition->title,
                    'url'       => $competition->url(),
                    'allPrizes' => $allPrizes,
                    'game'      => [
                        'name'  => $game->name(),
                        'url'   => $game->url(),
                        'image' => getImage($game->gamePictures, 0, 'thumb') ?: getImage($game->gamePictures, 0, 'original') ?: '',
                    ],
                    'type'      => $competition->type()->get('name'),
                    'capacity'  => $competition->capacity,
                    'filled'    => $competition->filledCapacity(),
                    'createdAt' => verta($competition->created_at)->format('H:i Y.n.j'),
                    'date'      => verta($competition->created_at)->format('Y/n/j'),
                    'time'      => verta($competition->created_at)->format('H:i'),
                    'isOnline'  => (bool) $competition->is_online,
                    'status'    => $competition->displayStatus(),
                    'approval'  => $competition->isDraft() ? null : [
                        'id'          => (int) $competition->approval_status,
                        'name'        => $competition->approvalLabel(),
                        'note'        => $competition->isRejected() ? $competition->approval_note : null,
                        'pendingEdit' => !is_null($competition->pendingRevision),
                    ],
                    'editUrl'   => route('dashboard.competitions.edit', $competition->id),
                    'isAdmin'   => $competition->user_id != $this->user->id && $this->user->type != '1',
                ];
            });
        }

        return $result;
    }

    /** competitions the user created plus the ones they accepted as competition admin */
    private function managedCompetitions()
    {
        $userId = $this->user->id;

        return Competition::query()->where(function ($query) use ($userId) {
            $query->where('user_id', $userId)
                ->orWhereHas('competitionAdmins', fn ($admins) => $admins->active()->where('user_id', $userId));
        });
    }

    public function createCompetitions()
    {
        if (!allow_to_create_tournaments()) {
            return redirect()->route('dashboard.settings')->with(['success' => " تکمیل پروفایل و احراز هویت برای شرکت در مسابقات، برگزاری مسابقات و دریافت جوایز الزامیست "]);
        }
        return view('frontend.dashboard.create-tournament-new', [
            'user'  => $this->user,
            'types' => $this->competitionService->getAvailableTypes(),

        ]);
    }
    public function createCustomCompetitions($tournamentType, ?Competition $draft = null)
    {
        if (!$this->canCreateThisType($tournamentType)) {
            return redirect()->route('dashboard.competitions.create')
                ->with(['success' => "شما مجوز ساخت این مدل مسابقه را ندارید"]);
        }


        if (!$draft && !$this->competitionService->canCreateMoreCompetitions()) {
            $maxCount = $this->competitionService->getMaxCompetitionsCanCreate();
            return redirect()->route('dashboard.competitions.create')
                ->with(['error' => "تعداد مجاز برای ایجاد مسابقه در ماه $maxCount میباشد ", 'proLockCount' => !$this->user->is_VIP]);
        }



        if (!allow_to_create_tournaments()) {
            return redirect()->route('dashboard.settings')->with(['success' => " تکمیل پروفایل و احراز هویت برای شرکت در مسابقات، برگزاری مسابقات و دریافت جوایز الزامیست "]);
        }
        $games     = Game::where('publish', '1')->get(['id', 'name', 'faName', 'teams_enabled']);
        $provinces = $this->getUserProvinces();


        $typeId                = CompetitionTypes::getTypeId($tournamentType);
        $params['maxCapacity'] = $this->competitionService->getMaxCapacity($typeId);
        $commission =$this->user->isVIP() ? $this->options->getVipCommission() : $this->options->getRegularCommission();

        return view('frontend.dashboard.create-tournament', [
            'user'                       => $this->user,
            'games'                      => $games,
            'type_of_tournament'         => $tournamentType,
            'type_of_tournament_name'    => CompetitionTypes::getLabel($tournamentType),
            'type_id'                    => $typeId,
            'provinces'                  => $provinces ?? [],
            'ExtraData'                  => $this->competitionService->generateExtraData($tournamentType, $params),
            'maxCapacity'                => $params['maxCapacity'],
            'proMaxCapacity'             => $this->getProMaxCapacity($typeId),
            'maxChances'                 => self::MAX_RETRIES,
            'maxEntryPrice'              => $this->competitionService->getMaxEntryPrice(),
            'MaxTotalAwards'             => $this->competitionService->getMaxTotalAwards(),
            'allowSentSMSToParticipants' => $this->competitionService->getAllowSentSMSToParticipants(),

            'maxAwards' => self::MAX_NUMBERS_OF_AWARDS,
            'commission' => $commission,
            'draft'      => $draft,
        ]);
    }

    /**
     * Re-opens a saved draft in the (new) create form with its stored values pre-filled.
     * Submitting that form creates the competition and removes the draft (see "draft" hidden input).
     */
    private function editDraftInCreateForm(Competition $competition)
    {
        $restriction = $competition->restrictions()->first();
        $prizes      = $competition->prizes()->value ?? null;
        $chances     = $competition->retryChances()->value ?? null;
        $prizes      = $prizes ? array_map(fn ($p) => is_object($p) ? $p->amount : (is_array($p) ? ($p['amount'] ?? '') : $p), (array) json_decode($prizes)) : [];
        $chances     = $chances ? (array) json_decode($chances) : [];
        $isPresence  = $competition->is_online == 0;
        $location    = $isPresence ? [
            'latitude'  => optional($competition->meta()->firstWhere(['key' => 'latitude']))->value,
            'longitude' => optional($competition->meta()->firstWhere(['key' => 'longitude']))->value,
        ] : [];
        $group = $this->competitionService->getDependencies()->getWinnerRulesManager()->getGroupCompetitionData($competition);

        $input = [
            'title'                 => $competition->title,
            'slug'                  => $competition->slug,
            'description'           => $competition->content,
            'rules'                 => $competition->rules(),
            'game_id'               => $competition->game_id,
            'is_team'               => (int) $competition->is_team,
            'team_starter_count'    => $competition->team_starter_count,
            'team_reserve_count'    => $competition->team_reserve_count,
            'platforms'             => $competition->consoles()->pluck('consoles.id')->all(),
            'capacity'              => $competition->capacity,
            'entry_price'           => $competition->entry_price,
            'elimination_mode'      => $competition->elimination_mode,
            'third_place'           => (int) $competition->third_place,
            'start_at'              => $competition->start_at ? $competition->timestamp() : '',
            'registration_deadline' => $competition->registration_deadline ? \Carbon\Carbon::parse($competition->registration_deadline)->timestamp : '',
            'is_presence'           => $isPresence ? 1 : 0,
            'address'               => $competition->address,
            'province'              => $competition->province_id,
            'city'                  => $competition->city_id,
            'latitude'              => $location['latitude'] ?? null,
            'longitude'             => $location['longitude'] ?? null,
            'is_private'            => $competition->is_public ? 0 : 1,
            'want_send_sms'         => (int) $competition->want_send_sms,
            'awards'                => $prizes ?: ['', ''],
            'hasRetryChances'       => $chances ? 1 : 0,
            'retryChances'          => $chances ?: [''],
            'have_restrictions'     => $restriction ? 1 : 0,
            'restric_province'      => $restriction->province ?? null,
            'restric_city'          => $restriction->city ?? null,
            'gender'                => $restriction->gender ?? 0,
            'min_age'               => $restriction->min_age ?? null,
            'max_age'               => $restriction->max_age ?? null,
            'ranking_from'          => $restriction->ranking_from ?? null,
            'ranking_to'            => $restriction->ranking_to ?? null,
        ];
        foreach (['count_of_group', 'count_of_each_group_members', 'count_of_each_group_goNext'] as $key) {
            if (is_array($group) && isset($group[$key])) {
                $input[$key] = $group[$key];
            }
        }
        request()->session()->flashInput(array_merge(
            array_filter($input, fn ($v) => !is_null($v)),
            request()->session()->getOldInput()
        ));

        return $this->createCustomCompetitions($this->competitionService->competitionTypesToSlug($competition->type), $competition);
    }


    public function ajaxCompetitionForm(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'action'  => ['required', 'string', 'in:check_slug,consoles'],
            'slug'    => ['required_if:action,check_slug', 'string'],
            'game_id' => ['required_if:action,consoles', 'integer', 'exists:games,id'],
        ]);
        $result = [];
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // نمایش اخرین خطا
        } else {
            $action = $request->get('action');
            if ($action == 'check_slug') {
                $slug           = slugify($request->get('slug'));
                $result['ok']   = is_null(Competition::firstWhere('slug', $slug));
                $result['slug'] = $slug;
            } elseif ($action == 'consoles') {
                $game               = Game::firstWhere('id', $request->get('game_id'));
                $result['ok']       = true;
                $result['consoles'] = $game->consoles()->get()->map(function ($console) {
                    return [
                        'id'   => $console->id,
                        'name' => $console->name('en') ?? '',
                    ];
                });
            }
        }
        return $result;
    }

    /**
     * Step before publishing: validates the whole form and tells the wizard whether the wallet covers the cost.
     * When it does not, the validated form is kept (cache, 2h) under a token the wallet-charge order carries,
     * so CallbackController can create the competition once the gateway payment is verified.
     */
    public function prepayCompetition(PrepayCompetitionRequest $request)
    {
        $cost      = $request->costBreakdown();
        $balance   = (int) $this->user->wallet;
        $shortfall = max(0, $cost['total'] - $balance);

        $response = ['ok' => true, 'need_payment' => $shortfall > 0, 'cost' => $cost, 'balance' => $balance, 'shortfall' => $shortfall];

        if ($request->boolean('is_team')) {
            $rate = \App\Services\Competition\TeamCompetitionSettings::refundPercentage();
            if ($request->has('team_refund_policy_quote') && (int) $request->input('team_refund_policy_quote') !== $rate) {
                throw \Illuminate\Validation\ValidationException::withMessages(['team_refund_policy_quote'=>'سیاست بازپرداخت تغییر کرده است. صفحه را دوباره باز کنید.']);
            }
            $response['team_refund_policy_quote'] = $rate;
        }
        if ($shortfall > 0) {
            $token = Str::random(40);
            Cache::put(self::PREPAY_CACHE_PREFIX . $token, [
                'user_id' => $this->user->id,
                'data'    => array_merge($request->validated(), ['is_fake' => $request->is_fake],
                    $request->boolean('is_team') ? ['team_refund_policy_quote' => $response['team_refund_policy_quote']] : []),
            ], now()->addHours(2));
            $response['token'] = self::PREPAY_ORDER_PREFIX . $token;
        }

        return response()->json($response);
    }

    public function storeCompetitions(StoreCompetitionRequest $request, CompetitionService $competitionService)
    {
        try {
            $competition = $competitionService->storeCompetition(array_merge($request->validated(),['is_fake'=>$request->is_fake]), $this->user);
        } catch (\Exception $exception) {
            return Redirect::back()->withInput()->withErrors([$exception->getMessage()]);
        }
        return Redirect::route('dashboard.competitions.edit', $competition->id);
    }



    public function editCompetitions($competition_id)
    {
        //Collect Data to show
        $competition = $this->getCompetition($competition_id);

        // check access
        if (!$competition->caneEdit()) {
            abort(404);
        }


        $participants = $competition->participants()
            ->with([
                "participant",
            ])
            ->orderBy('placement', 'ASC')->get();



        $invites = $competition->invites()->where('status', '<>', 0)->with('invited')->get();

        $provinces = $this->getUserProvinces();




        //Get Thumbnail Media ID
        $thumbnail = $competition->meta()->firstWhere(['key' => 'thumbnail']);
        if (!is_null($thumbnail)) {
            $thumbnail = $thumbnail->value;
        }

        //Get Banner Media ID
        $banner = $competition->meta()->firstWhere(['key' => 'banner']);
        if (!is_null($banner)) {
            $banner = $banner->value;
        }

        // edits of a published competition wait for the admin: show what is pending
        $pendingRevision = $competition->pendingRevision()->first();
        $heldMedia       = $pendingRevision->media ?? [];
        if (array_key_exists('thumbnail', $heldMedia)) {
            $thumbnail = $heldMedia['thumbnail'];
        }
        if (array_key_exists('banner', $heldMedia)) {
            $banner = $heldMedia['banner'];
        }
        $removedMedia = $pendingRevision ? $pendingRevision->removedMediaIds() : [];

        // return $competition->gallery;
        $gallery = $competition->meta()->whereIn('key', ['gallery', CompetitionApprovalService::PENDING_GALLERY_KEY])
            ->with('media')->latest()->get()->filter(fn ($item) => $item->media)->values()
            ->map(function ($item) use ($banner, $thumbnail, $removedMedia) {
            return [
                'pending'        => $item->key === CompetitionApprovalService::PENDING_GALLERY_KEY,
                'pendingRemoval' => in_array((string) $item->media->id, $removedMedia, true),
                'id'          => $item->media->id,
                'name'        => $item->media->name,
                'description' => $item->media->description,
//                'size'        => $item->media->size(config('app.media.competitions.disk')),
                'type'        => $item->media->type,
                'url'         => $item->media->pathAsUrl(),
                'asThumbnail' => ($thumbnail == $item->media->id),
                'asBanner'    => ($banner == $item->media->id),
            ];
        });


        if ($competition->publish == 0) {
            return $this->editDraftInCreateForm($competition);
        }

        $view         = $competition->publish == 0 ? "frontend.dashboard.draft-tournament" : "frontend.dashboard.edit-tournament";
        $retryChances = $competition->retryChances()->value ?? [];
        if ($retryChances) {
            $retryChances = json_decode($retryChances);
        }

        // Site admins may change the game of a published competition too
        if ($competition->publish != 0 && isAdmin()) {
            $games = Game::where('publish', '1')->get(['id', 'name', 'faName']);
        }

        //Draft
        if ($competition->publish == 0) {
            $games = Game::where('publish', '1')->get(['id', 'name', 'faName']);
            if (!allow_to_create_tournaments()) {
                return redirect()->route('dashboard.settings')->with(['success' => " تکمیل پروفایل و احراز هویت برای شرکت در مسابقات، برگزاری مسابقات و دریافت جوایز الزامیست "]);
            }
            $prizes = $competition->prizes()->value ?? [];
            //Save Location
            if ($competition->is_online == 0) {
                $latitude  = $competition->meta()->firstWhere(['key' => 'latitude'])->value;
                $longitude = $competition->meta()->firstWhere(['key' => 'longitude'])->value;
            }
        }




        $groupCompetitionData = $this->competitionService->getDependencies()->getWinnerRulesManager()
            ->getGroupCompetitionData($competition);


        $WinnerRuleValues = $this->competitionService->getDependencies()->getWinnerRulesManager()
            ->getWinnerRulesFromCompetition($competition);


        $competitionTypeSlug = $this->competitionService->competitionTypesToSlug($competition->type);



        $params      = ['competition' => $competition];

        $matchesView = $this->competitionService->generateMatchView($competition->type, $params);


        if ( $competition->currentStep() == Competition::FIRST_STEP &&
            $competition->isElimination() ) {
            //   dd($competition->type());
            try {
                $competition->fixNullMatches();
            }catch (\Exception $exception){
                Log::channel('debug')->error('Error: ' . $exception->getMessage(), [
                    'file' => $exception->getFile(),
                    'line' => $exception->getLine(),
                ]);
            }
        }



        $maxCapacity = $this->competitionService->getMaxCapacity($competition->type);

        $makeNewStepBTNText = "ثبت نتایج";
        if($competition->isLeague()){
            $makeNewStepBTNText = " ثبت و اتمام لیگ";
        }

        return view($view, [
            'user'         => $this->user,
            'competition'  => $competition,
            'makeNewStepBTNText'  => $makeNewStepBTNText,
            'participants' => $participants,
            'provinces'    => $provinces,
            'restrictions' => $competition->restrictions()->first() ?? [],
            'invites'      => $invites,
            'games'        => $games        ?? [],
            'prizes'       => $prizes       ?? [],
            'retryChances' => $retryChances ?? [],
            'latitude'     => $latitude     ?? '',
            'longitude'    => $longitude    ?? '',
            'gallery'      => $gallery,
            'pendingRevision' => $pendingRevision,
            'ExtraData'    => $this->competitionService->generateExtraData(
                $competitionTypeSlug,
                [
                    'groupCompetitionData' => $groupCompetitionData,
                    'competition'          => $competition,
                    'winnerRuleValues'     => $WinnerRuleValues,
                    'maxCapacity'          => $maxCapacity,
                ]
            ),
            'groupCompetitionData' => $groupCompetitionData,
            'extraBtnsActions' => view('frontend.dashboard.CompetitionsTypes.ExtraBtnActions', [
                'competition' => $competition,
            ])->render(),
            'matchesView'                => $matchesView,
            'location'                   => $competition->getLocation(),
            'maxCapacity'                => $maxCapacity,
            'proMaxCapacity'             => $this->getProMaxCapacity((int) $competition->type),
            'MaxTotalAwards'             => $this->competitionService->getMaxTotalAwards(),
            'allowSentSMSToParticipants' => $this->competitionService->getAllowSentSMSToParticipants(),
            'maxChances'                 => self::MAX_RETRIES,
            'maxAwards'                  => self::MAX_NUMBERS_OF_AWARDS,
            // only unofficial competitions use fake matches (and the table may not exist on every environment)
            'fakeMatches'                => ($competition->is_fake && \Illuminate\Support\Facades\Schema::hasTable('fake_matches'))
                ? FakeMatch::where('competition_id', $competition->id)->get()->groupBy('step')->sortKeys()
                : collect(),
        ]);
    }



    protected function getUserProvinces()
    {
        $country = $this->user->country()->first();

        if ($country) {
            return $country->provinces()->get();
        }

        return [];
    }



    protected function fetchParticipants($competition)
    {
        $participants = $competition->participants()->with('participant')->orderByRaw('RAND()')->get();

        if (count($participants) <= 0) {
            throw new Exception("شرکت کننده ایی برای این مسابقه ثبت نشده  ");
        }

        return $participants;
    }


    protected function createLeagueMatchesSeparated($teams, $isDoubleRound = true)
    {
        // مثال استفاده
        //  $teams = ['Team A', 'Team B', 'Team C', 'Team D'];
        //  $isDoubleRound = true; // برای لیگ رفت و برگشتی true و برای فقط رفت false
        //   $matches = $this->createLeagueMatchesSeparated($teams, $isDoubleRound);
        $totalRounds = count($teams) - 1; // تعداد دورهای کامل برای بازی‌های رفت
        //  $isDoubleRound = count($matches) > $totalRounds; // بررسی آیا لیگ رفت و برگشتی است

        $numberOfTeams = count($teams);
        if ($numberOfTeams % 2 != 0) {
            // افزودن تیم فرضی برای حفظ تعادل
            $teams[] = null;
            $numberOfTeams++;
        }

        $matchesReturn     = [];
        $matchesFirstRound = [];
        $totalRounds       = $numberOfTeams - 1;
        $matchesPerRound   = $numberOfTeams / 2;

        for ($round = 0; $round < $totalRounds * ($isDoubleRound ? 2 : 1); $round++) {
            for ($match = 0; $match < $matchesPerRound; $match++) {
                $home = ($round + $match)                      % ($numberOfTeams - 1);
                $away = ($numberOfTeams - 1 - $match + $round) % ($numberOfTeams - 1);
                if ($match == 0) {
                    $away = $numberOfTeams - 1;
                }

                // تعیین اینکه آیا مسابقه جزو دور رفت یا برگشت است
                if ($round < $totalRounds) {
                    $matchesFirstRound[$round + 1][] = [$teams[$home], $teams[$away]];
                } else {
                    $matchesReturn[$round - $totalRounds + 1][] = [$teams[$away], $teams[$home]];
                }
            }
        }

        return ['firstRound' => $matchesFirstRound, 'returnRound' => $matchesReturn];
    }





    /**
     * @param $competition_id
     * @return mixed
     * @description get competition by id only if user has access to manage it
     */
    private function getCompetition($competition_id)
    {
        /** @var Competition $competition */
        $competition = Competition::query()
            ->with(["allFrozenAssets","consoles"])
            ->firstWhere('id', (int) $competition_id);
        if (is_null($competition)) {
            abort(404);
        }


        return $competition;
    }



    /**
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     * @description showing user played tournament's Page
     */
    public function myPlays()
    {
        return view('frontend.dashboard.history-game', [
            'user' => $this->user,
        ]);
    }

    /**
     * @param Request $request
     * @return array
     * @description get user played tournament's API
     */
    public function ajaxMyPlays(Request $request)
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
            $status = (int)$request->get('status') ?? 0;
            $search = $request->get('s')           ?? 0;



            $result['currentPage'] = $page = $request->has('page') ? (int)$request->get('page') : 1;
            $result['perPage']     = self::COMPETITION_PER_PAGE;
            $skip                  = ($page * self::COMPETITION_PER_PAGE) - self::COMPETITION_PER_PAGE;

            $competitions = $this->user->participatedCompetitions()->latest();



            $gameRanks = $this->user->gameRanks();

            //Search
            if ($search) {
                $competitions->where(function ($query) use ($search) {
                    $query->where('competitions.id', 'LIKE', "%$search%")
                        ->orWhere('competitions.title', 'LIKE', "%$search%")
                        ->orWhere('competitions.slug', 'LIKE', "%$search%");
                });
            }
            if ($status) {
                $competitions->when($status > 0, function ($query) use ($status) {
                    return $query->where('competitions.status', $status);
                });
            }

            $result['countAll'] = $competitions->count();



            //  dd( $competitions->skip($skip)->take(self::COMPETITION_PER_PAGE)->get());

            $result['competitions'] = $competitions->skip($skip)->take(self::COMPETITION_PER_PAGE)->get()->map(function ($competition) {
                /** @var Participant $participants */
                /** @var Competition $competition */

                $game = $competition->game();



                $participants = $competition->participants
                    ->where('competition_id', $competition->id)
                    ->where('participant_type', $this->user->getMorphClass())
                    ->where('participant_id', $this->user->id)
                    ->first();

                if (is_null($participants)) {
                    return[];
                }

                //->participant->placement
                $creator = $competition->creator();

                $cansel_route = false;

                if ($participants->can_cansel()) {
                    $cansel_route = route('dashboard.competitions.cansel', ['id' => $competition->id]);
                }
                if ($competition->isEnd()) {
                    $cansel_route = false;
                }


                $data = [
                    'id'    => $competition->id,
                    'title' => $competition->title,
                    'url'   => $competition->url(),
                    'game'  => [
                        'name'         => $game->name(),
                        'url'          => $game->url(),
                        'image'        => getImage($game->gamePictures, 0, 'thumb') ?: asset('/assets/img/default.jpg'),
                        'cansel_route' => $cansel_route,
                        'active_quota' => $participants->can_cansel() ? $competition->participants
                            ->where('participant_type', $this->user->getMorphClass())
                            ->where('participant_id', $this->user->id)
                            ->where('status', '!=', \App\Enums\ParticipantStatus::CANCELED)
                            ->count() : 0,
                        'placement'    => $participants->placement ?? 0,

                    ],
                    'type'    => $competition->type()->get('name'),
                    'creator' => [
                        'displayName' => $creator->displayName(false),
                        'url'         => $creator->url(),
                        'avatar'      => $creator->avatar('xs'),
                    ],
                    'createdAt' => verta($competition->created_at)->format('Y/n/j - H:i'),
                    'status'    => config("app.competitionStatuses.{$competition->status}"),
                    'myScore'   => "",//$competition->playerData($this->user->id)->get('rank'),
                ];
                if (!is_null($notification = $competition->notifications()->first())) {
                    $data['notification'] = [
                        'text' => $notification->data['text'],
                        'time' => verta($notification->created_at)->formatDifference(),
                    ];
                }
                return $data;
            });
        }
        return $result;
    }

    /**
     * @param $participant_id
     * @param $competition
     * @return mixed
     * @description it return's a player or a tournament if exists
     */
    private function getPlayer($participant_id, $competition)
    {
        $player = $competition->participants()->with('participant')->firstWhere(['id' => $participant_id]);
        if (is_null($player)) {
            abort(403);
        }
        return $player;
    }

    /**
     * @param Request $request
     * @param $competition_id
     * @description get some actions by tournament manager and handle it with some private functions
     */
    public function actionHandler(Request $request, $competition_id)
    {
        $this->commandHandler->registerBaseCompetitionCommands();
        $competition = $this->getCompetition($competition_id);
        $action      = $request->get('action');

        if (!$this->canRunAction($competition, (string) $action)) {
            return [
                'ok'  => false,
                'msg' => 'شما به این بخش دسترسی ندارید',
            ];
        }

        try {
            return $this->commandHandler->handle($action, $competition);
        } catch (Exception $exception) {

            Log::channel('debug')->error('Error: ' . $exception->getMessage(), [
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);

            return [
                'ok'  => false,
                'msg' => $exception->getMessage(),
            ];
        }
    }



    /**
     * Permission each manage action needs. Actions not listed here require full access.
     * `null` means the command authorises the user itself (players also use it).
     */
    private const ACTION_PERMISSIONS = [
        'set-time'            => 'set_time',
        'set-match-time'      => 'set_time',
        'set-result'          => null,
        'add-match'           => 'set_result',
        'start'               => 'start_end',
        'new-step'            => 'start_end',
        'shuffle'             => 'draw',
        'makeGroups'          => 'draw',
        'drawLeague'          => 'draw',
        'showMatches'         => 'any',
        'cancel'              => 'cancel',
        'upload-media'        => 'gallery',
        'remove-media'        => 'gallery',
        'media-info'          => 'gallery',
        'restrict'            => 'ban',
        'unrestrict'          => 'ban',
        'invite'              => 'invite',
        'cancel-invite'       => 'invite',
        'update-settings'         => 'full',
        'update-settings-limited' => 'any',   // field groups checked in LimitedSettingsService
        'invite-admin'        => 'full',
        'cancel-admin-invite' => 'full',
        'update-admin'        => 'full',
        'remove-admin'        => 'full',
    ];

    private function canRunAction(Competition $competition, string $action): bool
    {
        if (!array_key_exists($action, self::ACTION_PERMISSIONS)) {
            return $competition->canManage(CompetitionAdminPermission::FULL->value);
        }

        $permission = self::ACTION_PERMISSIONS[$action];

        if (is_null($permission)) {
            return true;
        }

        if ($permission === 'any') {
            return $competition->caneEdit();
        }

        return $competition->canManage($permission);
    }

    public function storeAnnouncement(Request $request)
    {
        $competition = $this->getCompetition($request->get('competition_id'));
        if (!$competition->canManage(CompetitionAdminPermission::DESCRIPTION->value)) {
            abort(403);
        }

        $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', new HTMLContent(), 'max:10240'],
        ]);

        $announcement                 = new Announcement();
        $announcement->title          = $request->get('title');
        $announcement->description    = $request->get('description');
        $announcement->competition_id = $request->get('competition_id');
        $announcement->save();

        AnnouncementCompetitionEvent::dispatch($competition, $announcement);



        $previousUrl = URL::previous();
        $url         = $previousUrl . '#announcements';
        return Redirect::to($url)->with(['message' => "با موفقیت ثبت شد"]);
    }


    // NEW


    //User cansel match
    public function cansel($id)
    {
        try {
            $competition_id = (int) $id; // شناسه مسابقه مورد نظر
            $this->commandHandler->registerWithdrawTournamentCommands();
            $competition = Competition::find($competition_id);
            $this->commandHandler->handle('withdraw-from-tournament', $competition);

            return redirect()->back()->with('success', 'شما با موفقیت از مسابقه انصراف دادید.');
        } catch (Exception $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }
    }

    /** Pro-only capacity ceiling shown as a locked upsell to non-Pro users; null for Pro users. */
    private function getProMaxCapacity(int $typeId): ?int
    {
        if ($this->user->isVIP()) {
            return null;
        }
        return (int) match ($typeId) {
            CompetitionTypes::LEAGUE_ID => $this->options->getMaxLeagueCapacity(),
            CompetitionTypes::GROUP_ID  => $this->options->getMaxGroupCapacity(),
            default                     => $this->options->getMaxEliminationCapacity(),
        };
    }

    private function canCreateThisType($tournamentType): bool
    {
        $allowTypes = array_column($this->competitionService->getAvailableTypes(), "name");
        return in_array($tournamentType, $allowTypes);
    }
}
