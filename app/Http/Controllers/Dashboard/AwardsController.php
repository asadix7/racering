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
    private const AWARDS_PER_PAGE = 4;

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
        return view('frontend.dashboard.awards', [
            'user' => auth()->user(),
        ]);
    }

    // My Awards Ajax Pagination , Search & ...
    public function ajaxAwards(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => ['nullable', 'integer', 'min:1'],
            'type' => ['integer'],
        ]);
        $result = [];
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // نمایش اخرین خطا
        } else {
            $result['currentPage'] = $page = $request->has('page') ? (int)$request->get('page') : 1;
            $rank                  = (int)$request->get('type', 0 );
            $game_name             = $request->get('s', null);

            $result['perPage'] = self::AWARDS_PER_PAGE;
            $skip              = ($page * self::AWARDS_PER_PAGE) - self::AWARDS_PER_PAGE;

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
                ->when($game_name, function ($query) use ($game_name) {

                    $query->whereHas('participant.competition.gameRelation', function ($query) use ($game_name) {
                        $query->where('title', 'LIKE', "%$game_name%");
                    });
                })
                ->with(['participant','competition'])
                ->latest();



            $result['countAll'] = (clone $awardsQuery)->count();

            $aw = $awardsQuery->skip($skip)->take(self::AWARDS_PER_PAGE)->get()->reject(function ($award) {
                return is_null($award->participant);
            });


            // $sql = $awards->toSql();


            $res = [];
            foreach ($aw as $award) {
                /** @var MatchModelTrait $match */
                $match = $award->participant->matches()->latest()->first();
                $host  = $match->host;
                $guest   = $match->guest;
                $competition = $match->competition;
                $creator     = $competition->creatorAw;
                $game        = $competition->gameAw;

                $res[]       = [
                    'host' => [
                        'id'              => $host->id,
                        'displayName'     => $host->displayName(),
                        'avatar'          => $host->user->avatar('xs'),
                        'username'        => $host->user->username,
                        'url'             => $host->user->url(),
                        'score'           => $match->host_score + 1,
                        'competitionRank' => '', //$competition->playerData($host)->get('rank'),
                        'hasTick'         => $host->user->blueTick(),
                        'placement'       => $host->placement,
                    ],
                    'guest' => [
                        'id'              => $guest->id,
                        'displayName'     => $guest->displayName(),
                        'avatar'          => $guest->user->avatar('xs'),
                        'username'        => $guest->user->username,
                        'url'             => $guest->user->url(),
                        'score'           => $match->guest_score + 1,
                        'competitionRank' => '', //$competition->playerData($guest)->get('rank'),
                        'hasTick'         => $guest->user->blueTick(),
                        'placement'       => $guest->placement,
                    ],
                    'competition' => [
                        'id'      => $competition->id,
                        'title'   => $competition->title,
                        'creator' => [
                            'displayName' => $creator->displayName(false),
                            'avatar'      => $creator->avatar('xs'),
                            'url'         => $creator->url(),
                        ],
                        'url'  => $competition->url(),
                        'game' => $game->name('fa'),
                        'type' => $competition->type(),
                    ],
                    'startAt' => \verta($match->start_at)->format('Y.n.j H:i'),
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
