<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Enums\CompetitionStatus;
use App\Models\Competition\Competition;
use App\Models\Country;
use App\Models\Game;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;

class ModeratorController extends Controller
{
    //    public function index()
    //    {
    //        $games = Game::where(['publish'=>'1'])->get();
    //        $provinces = Country::find(1)->provinces()->get();
    //        $users = User::select('username', 'status', 'displayName', 'email', 'id')->whereHas('competitions')->withCount('competitions')->orderBy('competitions_count', 'desc')->get();
    //        return view('frontend.moderators', compact('users','games','provinces'));
    //    }

    public const PLAYER_PER_PAGE = 20;
    public function index()
    {
        $games     = Game::where(['publish' => '1'])->get();
        $users     = User::select('username', 'status', 'type', 'displayName', 'email', 'id', 'rank')->whereHas('competitions')->withCount('competitions');
        $countAll  = $users->count();
        $this->orderByRating($users);
        $hasMore   = ($countAll > self::PLAYER_PER_PAGE);
        $provinces = Country::find(1)->provinces()->get();

        return view('frontend.moderators', [
            'players'               => $users->take(self::PLAYER_PER_PAGE)->get(),
            'games'                 => $games,
            'countAll'              => $countAll,
            'hasMore'               => $hasMore,
            'paginator'             => $this->paginator($countAll, 1),
            'provinces'             => $provinces,
            'suggestedCompetitions' => $this->suggestedCompetitions(),
        ]);
    }

    public function ajaxSearch(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page'        => ['nullable', 'integer', 'min:1'],
            'game_id'     => ['nullable', 'integer', 'exists:games,id'],
            'country_id'  => ['nullable', 'integer', 'exists:countries,id'],
            'province_id' => ['nullable', 'integer', 'exists:provinces,id'],
            'city_id'     => ['nullable', 'integer', 'exists:cities,id'],
            'gender'      => ['nullable', 'integer', 'in:1,2'],
            's'           => ['nullable', 'string', 'max:255'],
        ]);
        $results = [];
        if ($validator->fails()) {
            $results = [
                'ok'  => false,
                'msg' => $validator->errors()->first(),
            ];
        } else {
            // Get Data And Paginate
            $page        = $request->filled('page') ? $request->get('page') : 1;
            $offset      = ($page * self::PLAYER_PER_PAGE) - self::PLAYER_PER_PAGE;
            $showedItems = $page * self::PLAYER_PER_PAGE;

            // Same set and default order as index(), so page 1 matches the server-rendered list
            $presentable = User::where('type', '<>', '0')->whereHas('competitions');

            if ($request->filled('s')) {
                $search = $request->get('s');
                $presentable->where(function ($query) use ($search) {
                    $query->where('username', 'LIKE', "%$search%")
                        ->orWhere('displayName', 'LIKE', "%$search%");
                });
            }

            if ($request->filled('game_id')) {
                $game_id = $request->get('game_id');
                $presentable->join('meta', function ($join) use ($game_id) {
                    $join->on('users.id', '=', 'meta.metable_id')
                        ->where('key', '=', "Game_Rank_{$game_id}");
                });
            }
            $presentable->select('users.*')->withCount('competitions');

            if ($request->filled('country_id')) {
                $presentable->where(['country_id' => $request->get('country_id')]);
            }

            if ($request->filled('province_id')) {
                $presentable->where(['province_id' => $request->get('province_id')]);
            }

            if ($request->filled('city_id')) {
                $presentable->where(['city_id' => $request->get('city_id')]);
            }

            if ($request->filled('gender')) {
                $presentable->where(['gender' => $request->get('gender')]);
            }

            $countAll            = $presentable->count();
            $this->orderByRating($presentable);
            if ($request->filled('game_id')) {
                $presentable->orderBy('meta.value', 'desc'); // game rank breaks ties
            }
            $results['ok']       = true;
            $results['countAll'] = $countAll;
            $results['hasMore']  = ($countAll > $showedItems);
            $results['pagination'] = view('components.pagination', ['paginator' => $this->paginator($countAll, (int) $page)])->render();
            $results['html']     = view('frontend.partials.moderator-cards', [
                'players'               => $presentable->skip($offset)->take(self::PLAYER_PER_PAGE)->get(),
                'suggestedCompetitions' => $this->suggestedCompetitions(),
            ])->render();
        }
        return $results;
    }

    private function paginator(int $total, int $page): LengthAwarePaginator
    {
        return new LengthAwarePaginator([], $total, self::PLAYER_PER_PAGE, $page, ['path' => route('moderators')]);
    }

    // Best average rating first, then most votes, then most competitions hosted
    private function orderByRating($query)
    {
        $subQuery = fn ($aggregate) => "(select {$aggregate} from likeables l join competitions c on c.id = l.likeable_id
            where l.likeable_type = ? and l.action = 'rate' and c.user_id = users.id)";
        $type     = (new Competition())->getMorphClass();

        $query->orderByRaw($subQuery('coalesce(avg(l.value), 0)') . ' desc', [$type])
            ->orderByRaw($subQuery('count(*)') . ' desc', [$type])
            ->orderBy('competitions_count', 'desc')
            ->orderBy('users.id'); // final tie-breaker: without it equal rows come back in arbitrary order on each refresh
    }

    private function suggestedCompetitions()
    {
        // Signing-up competitions come first; other statuses fill the rest so the slider has more slides
        return Competition::where(['publish' => '1', 'is_public' => '1'])
            ->where('status', '!=', CompetitionStatus::DRAFT)
            ->orderByRaw('status = ? desc', [CompetitionStatus::SIGNING_UP])
            ->latest()
            ->take(16)
            ->get();
    }
}
