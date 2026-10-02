<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Country;
use App\Models\Game;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class RankingController extends Controller
{
    public const PLAYER_PER_PAGE = 20;
    public function index(Request $request)
    {
        $games     = Game::where(['publish' => '1'])->get();
        $provinces = Country::find(1)->provinces()->get();

        $page              = (int) $request->get("page", 1);
        $currentPageOffset = $page <= 1 ? 0 : $page - 1;

        try {
            $this->validateRequest($request);
            $presentable = $this->getPlayersQuery($request);
            $countAll    = $presentable->count();
        } catch (\Exception $e) {
            return redirect()->back()->withErrors($e->getMessage());
        }

        $selectedGameData = null;
        if ($request->get("game_id") > 0) {
            $selectedId       = $request->get("game_id");
            $selectedGameData = $games->firstWhere('id', $selectedId);
        }

        $cities = [];
        if ($province_id = $request->get("province_id")) {
            $cities = City::query()->where("province_id", $province_id)->get();
        }

        // Paginate players
        $paginatedPlayers = $presentable->paginate(self::PLAYER_PER_PAGE)->withQueryString();

        // Podium & Leaderboard split logic
        $podium      = collect();
        $leaderboard = $paginatedPlayers;

        // Separate top 3 for the podium only on page 1 when no search is performed
        if ($page === 1 && !$request->filled('s')) {
            $podium      = $paginatedPlayers->take(3);
            $leaderboard = $paginatedPlayers->slice(3);
        }

        return view('frontend.leaderboard.index', [
            'players'          => $paginatedPlayers,
            'podium'           => $podium,
            'leaderboard'      => $leaderboard,
            'page'             => $page,
            'games'            => $games,
            'provinces'        => $provinces,
            'cities'           => $cities,
            'selectedGameData' => $selectedGameData,
            'pageCounter'      => $currentPageOffset * self::PLAYER_PER_PAGE,
            'countAll'         => $countAll,
        ]);
    }
    public function ajaxSearch(Request $request)
    {

        try {

            $this->validateRequest($request);


            // Get Data And Paginate
            $page        = $request->filled('page') ? $request->get('page') : 1;
            $offset      = ($page * self::PLAYER_PER_PAGE) - self::PLAYER_PER_PAGE;
            $showedItems = $page * self::PLAYER_PER_PAGE;


            $presentable =  $this->getPlayersQuery($request);

            $countAll            = $presentable->count();
            $results['ok']       = true;
            $results['countAll'] = $countAll;
            $results['hasMore']  = ($countAll > $showedItems);
            $results['items']    = $presentable->skip($offset)->take(self::PLAYER_PER_PAGE)->get()
                ->map(function ($item) {
                    /** @var User $item */

                    return [
                        'id'          => $item->id,
                        'displayName' => $item->displayName(),
                        'username'    => $item->username(),
                        'proIcon'         => $item->addProIcon(),
                        'url'         => $item->url(),
                        'placement'   => $item->placement(),
                        'avatar'      => $item->avatar('xs'),
                        'status'      => $item->status(),
                        'followed'    => has_like($item, true),
                        'skills'      => $item->gameSkills(6)->map(function ($game) {
                            return [
                                'name' => $game->name('en'),
                                'url'  => $game->url(),
                            ];
                        })->toArray(),
                    ];
                })->toArray();

            return $results;


        }catch (Exception $e){

            return [
                'ok'  => false,
                'msg' => $e->getMessage(),
            ];

            return \redirect()->back()->withErrors($e->getMessage());

        }

    }

    private function getPlayersQuery(Request $request)
    {

        $presentable = User::query()
            ->where('type', '<>', '0');
        if (!empty($search = $request->get('s'))) {
            $presentable->where(function ($query) use ($search) {
                $query->where('username', 'LIKE', "%$search%")
                    ->orWhere('displayName', 'LIKE', "%$search%");
            });
        }
        if ($request->get('game_id') > 0) {
            $game_id = $request->get('game_id');

            $presentable->join('meta', function ($join) use ($game_id) {
                $join->on('users.id', '=', 'meta.metable_id')
                    ->where('key', '=', "Game_Rank_{$game_id}");
            })
                ->orderByRaw('CAST(meta.value as SIGNED) DESC')
                ->select('users.*', 'meta.value as game_rank');
        }
        else {
            $presentable->orderByRaw('CAST(`rank` as SIGNED) DESC');
        }

        if ($request->get('province_id') > 0) {
            $presentable->where(['province_id' => $request->get('province_id')]);
        }
        if ($request->get('city_id') > 0) {
            $presentable->where(['city_id' => $request->get('city_id')]);
        }
        if ($request->get('gender') > 0) {
            $presentable->where(['gender' => $request->get('gender')]);
        }

       // dd($presentable->toSql());

        return $presentable;

    }

    private function validateRequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page'        => ['nullable', 'integer', 'min:1'],
            'game_id'     => ['nullable', /*'gt:0','exists:games,id'*/ 'integer' ],
            'country_id'  => ['nullable', /*'gt:0','exists:countries,id'*/ 'integer' ],
            'city_id'     => ['nullable', /*'gt:0','exists:cities,id'*/ 'integer' ],
            'gender'      => ['nullable', /*'gt:0',*/ 'integer', 'in:0,1,2'],
            's'           => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }


    }
}
