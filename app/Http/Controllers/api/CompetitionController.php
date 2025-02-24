<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Competition\Competition;
use App\Models\Console;
use App\Models\Game;
use App\Models\Tag;
use App\Rules\api\CategoryValidation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CompetitionController extends Controller
{
    public function index(Request $request)
    {
        $validations = [
            'limit'       => ['nullable', 'integer', 'max:50'],
            'page'        => ['nullable', 'integer'],
            'order'       => ['nullable', 'string', 'in:DESC,desc,ASC,asc'],
            'game_id'     => ['nullable', 'integer', 'exists:games,id'],
            'category_id' => ['nullable', 'integer', new CategoryValidation(morphName(Game::class))],
            'console_id'  => ['nullable', 'integer', 'exists:consoles,id'],
            'tag'         => ['nullable', 'string', 'exists:tags,name'],
            'status_id'   => ['nullable', 'integer', 'in:1,2,3,4'],
            'type_id'     => ['nullable', 'integer', 'in:1,2'],
            'price'       => ['nullable', 'array', 'size:2'],
            'search'      => ['nullable', 'string'],
        ];
        $validator = Validator::make($request->all(), $validations);
        $results   = [];
        if ($validator->fails()) {
            $error          = $validator->messages()->first();
            $results['ok']  = false;
            $results['err'] = $error;
        } else {
            // Default Values
            $limit  = is_null($request->limit) ? config('api.pagination_limit') : $request->limit;
            $page   = is_null($request->page) ? 1 : $request->page;
            $offset = ($page - 1) * $limit;
            $order  = is_null($request->order) ? 'DESC' : $request->order;
            $info   = [];
            if (!is_null($request->game_id)) {
                //Select From Game ID
                $game         = Game::find($request->game_id);
                $presentable  = Competition::where('game_id', $request->game_id)->where('publish', '1')->where('is_public', '1');
                $info['game'] = [
                    'game_id' => $game->id,
                    'url'     => route('games.single', $game->slug),
                    'name'    => [
                        'en' => $game->name,
                        'fa' => $game->faName,
                    ],
                    'excerpt' => $game->excerpt(),
                ];
            } elseif (!is_null($request->tag)) {
                // Select From Tag
                $tag         = Tag::firstWhere('name', $request->tag);
                $presentable = $tag->competitions();
                $info['tag'] = [
                    'name' => $tag->name,
                ];
            } else {
                // Select All
                $presentable = Competition::where('publish', '1')->where('is_public', '1');
                // Select * FROM comaptition Wherer publish=1 AND is_public= 1
            }

            //Select From Category
            if (!is_null($request->category_id)) {
                $category = Category::find($request->category_id);
                $games    = $category->games()->get()->pluck('id');
                $presentable->whereIn('game_id', $games);
                $info['category'] = [
                    'category_id' => $category->id,
                    'name'        => $category->name,
                    'url'         => route('games.category', $category->slug),
                    'description' => $category->description,
                    'type'        => $category->type,
                ];
            }

            // Select From Console
            if (!is_null($request->console_id)) {
                $console             = Console::find($request->console_id);
                $consoleCompetitions = $console->competitions()->get()->pluck('id');
                $presentable->whereIn('id', $consoleCompetitions);
                $info['console'] = [
                    'console_id' => $console->id,
                    'name'       => [
                        'en' => $console->name,
                        'fa' => $console->faName,
                    ],
                    'icon'        => $console->icon,
                    'description' => $console->description,
                ];
            }

            //Competitions Status
            if (!is_null($request->status_id)) {
                $presentable->where('status', $request->status_id);
                $info['status'] = config('app.competitionStatuses')[$request->status_id];
            }

            //Competitions Type
            if (!is_null($request->type_id)) {
                $presentable->where('type', $request->type_id);
                $info['type'] = config('app.competitionTypes')[$request->type_id];
            }

            //Price Filter
            if (!is_null($request->price)) {
                $presentable->whereBetween('entry_price', $request->price);
                $info['price'] = [
                    'from' => (int)$request->price[0],
                    'to'   => (int)$request->price[1],
                ];
            }

            //Search Query
            if (!is_null($request->search)) {
                $presentable->where(function ($query) use ($request) {
                    $query->where('title', 'LIKE', "%$request->search%")
                        ->orWhere('slug', 'LIKE', "%$request->search%")
                        ->orWhere('excerpt', 'LIKE', "%$request->search%")
                        ->orWhere('content', 'LIKE', "%$request->search%");
                });
            }

            $countAll = $presentable->count();

            $competitions = $presentable->orderBy('created_at', $order)
                ->skip($offset)
                ->take($limit)
                ->get();

            $info['filters'] = [
                'competitionTypes'    => array_values(config('app.competitionTypes')),
                'competitionStatuses' => array_values(config('app.competitionStatuses')),
                'consoles'            => Console::all()->map(function ($console) {
                    return [
                        'console_id' => $console->id,
                        'name'       => [
                            'en' => $console->name,
                            'fa' => $console->faName,
                        ],
                    ];
                }),
                'price' => [
                    'min' => (int)$presentable->min('entry_price'),
                    'max' => (int)$presentable->max('entry_price'),
                ],
            ];
            $info['countAll']    = $countAll;
            $info['countResult'] = $competitions->count();

            if ($competitions->count() > 0) {
                $results['ok']    = true;
                $results['info']  = $info;
                $results['items'] = $competitions->map(function ($competition) {
                    $game = $competition->game();


                    $creator = $competition->creator();
                    $data    = [
                        'competition_id' => $competition->id,
                        'url'            => route('competition.single', $competition->slug),
                        'title'          => $competition->title,
                        'excerpt'        => $competition->excerpt(),
                        'thumbnail'      => getImage($competition->competitionPicture, 0, '*'),
                        'creator'        => [
                            'displayName' => $creator->displayName(),
                            'username'    => $creator->username,
                            'avatar'      => $creator->avatar(),
                            'url'         => route('users.profile', $creator->username),
                        ],
                        'game' => [
                            'game_id' => $game->id,
                            'name'    => [
                                'en' => $game->name,
                                'fa' => $game->faName,
                            ],
                            'url'        => route('games.single', $game->slug),
                            'categories' => $game->categories()->get()->map(function ($category) {
                                return [
                                    'category_id' => $category->id,
                                    'name'        => $category->name,
                                    'url'         => route('games.category', $category->slug),
                                ];
                            }),
                        ],
                        'level'    => $competition->level(),
                        'type'     => $competition->type(),
                        'status'   => $competition->status(),
                        'start_at' => [
                            'timestamps' => strtotime($competition->start_at),
                            'en'         => $competition->start_at,
                            'fa'         => \verta($competition->start_at)->format('Y/n/j'),
                        ],
                        'maxCapacity'       => "{$competition->capacity} نفر",
                        'filledCapacity'    => $competition->filledCapacity()    > 0 ? "{$competition->filledCapacity()} نفر" : "ظرفیت خالی",
                        'remainingCapacity' => $competition->remainingCapacity() > 0 ? "{$competition->remainingCapacity()} نفر" : "ظرفیت خالی",
                        'entryPrice'        => $competition->entry_price         > 0 ? $competition->entry_price : 'رایگان',
                        'allPrize'          => $competition->allPrizes() != 0 ? $competition->allPrizes() : "ندارد",
                        'isOnline'          => (bool)$competition->is_online,
                        'consoles'          => $competition->consoles()->get()->map(function ($console) {
                            return [
                                'name' => [
                                    'en' => $console->name,
                                    'fa' => $console->faName,
                                ],
                                'icon'        => $console->icon,
                                'description' => $console->description,
                            ];
                        }),
                        'tags'      => array_column(iterator_to_array($competition->tags()->get()), 'name'),
                        'createdAt' => [
                            'timestamps' => strtotime($competition->created_at),
                            'en'         => $competition->created_at,
                            'fa'         => \verta($competition->created_at)->format('Y/n/j'),
                        ],
                    ];
                    if (!(bool)$competition->is_online) {
                        $country         = $competition->country();
                        $province        = $competition->province();
                        $city            = $competition->city();
                        $data['address'] = [
                            'country' => !is_null($country) ? [
                                'id'   => $country->id,
                                'code' => $country->code,
                                'name' => $country->name,
                            ] : null,
                            'province' => !is_null($province) ? [
                                'id'   => $province->id,
                                'name' => $province->name,
                            ] : null,
                            'city' => !is_null($city) ? [
                                'id'   => $city->id,
                                'name' => $city->name,
                            ] : null,
                            'address' => $competition->address,
                        ];
                    }
                    return $data;
                });
            } else {
                $results['ok']   = false;
                $results['err']  = "مسابقه ای یافت نشد";
                $results['info'] = $info;
            }
        }
        return $results;
    }
}
