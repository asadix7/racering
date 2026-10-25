<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Medal;
use App\Models\Participant;
use App\Models\Traits\MatchModelTrait;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class AwardsController extends Controller
{
    private const AWARDS_PER_PAGE = 9;

    //Get Authenticated User
    private User $user;
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $this->user = Auth::user();
            return $next($request);
        });
    }

    // My Awards
    public function myAwards()
    {
        $medals = Medal::whereHas('participant', function ($query) {
            $query->where('participant_type', 'user')
                ->where('participant_id', auth()->id());
        })
            ->where('has_prize', 1)
            ->with('competition.gameAw')
            ->get();

        $games = $medals->pluck('competition.gameAw')->filter()->unique('id')
            ->map(fn ($game) => ['id' => $game->id, 'name' => $game->name('fa')])
            ->values();

        $years = $medals->map(fn ($medal) => (int) verta($medal->created_at)->year)
            ->unique()->sortDesc()->values();

        return view('frontend.dashboard.awards', [
            'user'  => auth()->user(),
            'games' => $games,
            'years' => $years,
            'stats' => $this->summaryStats($medals),
        ]);
    }

    // Summary numbers for the top of the awards page (win rate card + medal badges)
    private function summaryStats($medals): array
    {
        $participations = auth()->user()->participations()->with('competition.gameAw')->get();

        $wins = $losses = $draws = 0;
        foreach ($participations as $participant) {
            if (is_null($participant->competition)) {
                continue;
            }
            $wins   += $participant->countWins();
            $losses += $participant->countLoses();
            $draws  += $participant->countDraws();
        }
        $played = $wins + $losses + $draws;

        $placements = $participations->pluck('placement')->filter();
        $topGame    = $participations->pluck('competition.gameAw')->filter()
            ->groupBy('id')->sortByDesc(fn ($group) => $group->count())->first();
        $last       = $participations->sortByDesc('created_at')->first();

        return [
            'winRate'      => $played ? (int) round($wins / $played * 100) : 0,
            'wins'         => $wins,
            'losses'       => $losses,
            'avgRank'      => $placements->isNotEmpty() ? round($placements->avg(), 1) : null,
            'topGame'      => optional($topGame?->first())->name('fa'),
            'lastMatch'    => $last ? verta($last->created_at)->formatDifference() : null,
            'competitions' => $participations->count(),
            'first'        => $medals->where('placement', 1)->count(),
            'second'       => $medals->where('placement', 2)->count(),
            'third'        => $medals->where('placement', 3)->count(),
        ];
    }

    // My Awards Ajax Pagination , Search & ...
    public function ajaxAwards(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => ['nullable', 'integer', 'min:1'],
            'type' => ['integer'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:12'],
        ]);
        $result = [];
        $res    = [];
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // نمایش اخرین خطا
        } else {
            $result['currentPage'] = $page = $request->has('page') ? (int)$request->get('page') : 1;
            $rank                  = (int)$request->get('type', 0 );
            $game_id               = (int)$request->get('game', 0);
            $year                  = (int)$request->get('year', 0);
            $search                = trim((string)$request->get('q', ''));

            $perPage           = (int)$request->get('per_page', self::AWARDS_PER_PAGE);
            $result['perPage'] = $perPage;
            $skip              = ($page * $perPage) - $perPage;

            $placement      = $rank;
            $selectedUserId = 17;


            $userId = $this->user->id;


            $awardsQuery = Medal::whereHas('participant', function ($query) use ($userId) {
                $query->where("participant_type", "user")
                    ->where("participant_id", $userId);
            })
                ->where('has_prize', 1) // فقط مدال‌هایی که جایزه دارند
                ->when($placement > 0, function ($query) use ($placement) {
                    $query->where('placement', $placement);
                })
                ->when($game_id > 0, function ($query) use ($game_id) {
                    $query->whereHas('competition', function ($query) use ($game_id) {
                        $query->where('game_id', $game_id);
                    });
                })
                ->when($search !== '', function ($query) use ($search) {
                    // match the competition title or the game's Persian / English name
                    $query->whereHas('competition', function ($query) use ($search) {
                        $query->where(function ($query) use ($search) {
                            $query->where('title', 'LIKE', "%$search%")
                                ->orWhereHas('gameAw', function ($query) use ($search) {
                                    $query->where('name', 'LIKE', "%$search%")
                                        ->orWhere('faName', 'LIKE', "%$search%");
                                });
                        });
                    });
                })
                ->when($year > 0, function ($query) use ($year) {
                    $from = \Hekmatinasser\Verta\Verta::getGregorian($year, 1, 1);
                    $to   = \Hekmatinasser\Verta\Verta::getGregorian($year + 1, 1, 1);
                    $query->where('created_at', '>=', sprintf('%04d-%02d-%02d', ...$from))
                        ->where('created_at', '<', sprintf('%04d-%02d-%02d', ...$to));
                })
                ->with(['participant','competition'])
                ->latest();



            $result['countAll'] = (clone $awardsQuery)->count();

            $awards = $awardsQuery->with('competition.gameAw')->skip($skip)->take($perPage)->get()
                ->reject(fn ($award) => is_null($award->competition));

            foreach ($awards as $award) {
                $competition = $award->competition;
                $res[] = [
                    'id'        => $award->id,
                    'placement' => (int) $award->placement,
                    'competition' => [
                        'id'           => $competition->id,
                        'title'        => $competition->title,
                        'url'          => $competition->url(),
                        'thumbnail'    => $competition->thumbnail(),
                        'game'         => optional($competition->gameAw)->name('fa'),
                        'participants' => $competition->filledCapacity(),
                    ],
                    'user' => [
                        'displayName' => $this->user->displayName(),
                        'avatar'      => $this->user->avatar('sm'),
                    ],
                ];
            }
        }

        $result['awards'] = $res;
        return json_encode($result);
    }


    public function ajaxAwardsold(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => ['nullable', 'integer', 'min:1'],
            'type' => ['integer'],
        ]);

        $result = ['ok' => true, 'awards' => [], 'countAll' => 0];

        if ($validator->fails()) {
            return response()->json([
                'ok' => false,
                'msg' => $validator->messages()->first()
            ], 422);
        }

        try {
            $page = $request->get('page', 1);
            $placement = $request->get('type', 0);
            $gameName = $request->get('s', '');
            $userId = auth()->id();

            $query = $this->user->awards()
                ->with(['match.competition.game', 'match.host.user', 'match.guest.user'])
                ->whereHas('match', function($q) use ($userId, $placement) {
                    $q->where(function($query) use ($userId, $placement) {
                        $query->whereHas('host', function($q) use ($userId, $placement) {
                            $q->where('participant_id', $userId)
                                ->when($placement > 0, fn($q) => $q->where('placement', $placement));
                        })->orWhereHas('guest', function($q) use ($userId, $placement) {
                            $q->where('participant_id', $userId)
                                ->when($placement > 0, fn($q) => $q->where('placement', $placement));
                        });
                    });
                })
                ->when($gameName, function($q) use ($gameName) {
                    $q->whereHas('match.competition', function($q) use ($gameName) {
                        $q->where('title', 'LIKE', "%$gameName%");
                    });
                })
                ->latest();

            $result['countAll'] = $query->count();
            $awards = $query->paginate(self::AWARDS_PER_PAGE, ['*'], 'page', $page);

            $result['awards'] = $awards->map(function($award) {
                $match = $award->match;
                if(!$match) return null;

                return $this->formatAwardData($match);
            })->filter()->values();

            $result['pagination'] = [
                'currentPage' => $awards->currentPage(),
                'lastPage' => $awards->lastPage(),
                'perPage' => $awards->perPage()
            ];

        } catch (\Exception $e) {
            return response()->json([
                'ok' => false,
                'msg' => 'خطا در دریافت اطلاعات'
            ], 500);
        }

        return response()->json($result);
    }

    private function formatAwardData($match)
    {
        $formatParticipant = function($participant) {
            return [
                'id' => $participant->id,
                'displayName' => $participant->displayName(),
                'avatar' => $participant->user->avatar('xs'),
                'username' => $participant->user->username,
                'score' => $participant->pivot->score ?? 0,
                'placement' => $participant->placement,
                'hasTick' => $participant->user->blueTick()
            ];
        };

        return [
            'host' => $formatParticipant($match->host),
            'guest' => $formatParticipant($match->guest),
            'competition' => [
                'id' => $match->competition->id,
                'title' => $match->competition->title,
                'game' => $match->competition->game->name('fa')
            ],
            'startAt' => verta($match->start_at)->format('Y.n.j H:i')
        ];
    }



}
