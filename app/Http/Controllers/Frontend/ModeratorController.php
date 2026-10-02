<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Game;
use App\Models\User;
use Illuminate\Http\Request;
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
        $users     = User::select('username', 'status', 'type', 'displayName', 'email', 'id')->whereHas('competitions')->withCount('competitions')->orderBy('competitions_count', 'desc');
        $countAll  = $users->count();
        $hasMore   = ($countAll > self::PLAYER_PER_PAGE);
        $provinces = Country::find(1)->provinces()->get();



        return view('frontend.moderators', [
            'players'   => $users->take(self::PLAYER_PER_PAGE)->get(),
            'games'     => $games,
            'countAll'  => $countAll,
            'hasMore'   => $hasMore,
            'provinces' => $provinces,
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

            $presentable = User::where('type', '<>', '0');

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
                })->orderBy('meta.value', 'desc')->select('users.*');
            } else {
                $presentable->orderBy('rank', 'desc');
            }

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
            $results['ok']       = true;
            $results['countAll'] = $countAll;
            $results['hasMore']  = ($countAll > $showedItems);
            $results['items']    = $presentable->skip($offset)
                ->take(self::PLAYER_PER_PAGE)->get()->map(function ($item) {
                    /** @var User $item */
                    return [
                    'id'          => $item->id,
                    'displayName' => $item->displayName(),
                    'username'    => $item->username(),
                    'url'         => $item->url(),
                    'proIcon'         => $item->addProIcon(),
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
        }
        return $results;
    }
}
