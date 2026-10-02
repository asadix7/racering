<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Console;
use App\Models\Game;
use App\Models\Tag;
use App\Models\User;
use App\Models\Meta;
use App\Rules\api\CategoryValidation;
use App\Rules\api\isPublshed;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class GameController extends Controller
{
    public static function index(Request $request)
    {
        $validations = [
            'limit'       => ['nullable', 'integer', 'max:50'],
            'page'        => ['nullable', 'integer'],
            'order'       => ['nullable', 'string', 'in:DESC,desc,ASC,asc'],
            'console_id'  => ['nullable', 'integer', 'exists:consoles,id'],
            'category_id' => ['nullable', 'integer', new CategoryValidation(morphName(Game::class))],
            'tag'         => ['nullable', 'string', 'exists:tags,name'],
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

            if (!is_null($request->tag)) {
                // Select From Tag
                $tag         = Tag::firstWhere('name', $request->tag);
                $presentable = $tag->games()->where('publish', '1');
                $info['tag'] = [
                    'name' => $tag->name,
                ];
            } else {
                // Select All
                $presentable = Game::where('publish', '1');
            }

            // Select From Category
            if (!is_null($request->category_id)) {
                $category      = Category::find($request->category_id);
                $categoryGames = $category->games()->get()->pluck('id');
                $presentable->whereIn('id', $categoryGames);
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
                $console      = Console::find($request->console_id);
                $consoleGames = $console->games()->get()->pluck('id');
                $presentable->whereIn('id', $consoleGames);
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

            //Search Query
            if (!is_null($request->search)) {
                $presentable->where(function ($query) use ($request) {
                    $query->where('name', 'LIKE', "%$request->search%")
                        ->orWhere('faName', 'LIKE', "%$request->search%")
                        ->orWhere('excerpt', 'LIKE', "%$request->search%")
                        ->orWhere('content', 'LIKE', "%$request->search%");
                });
            }

            $countAll = $presentable->count();

            $games = $presentable->orderBy('created_at', $order)
                ->skip($offset)
                ->take($limit)
                ->get();

            $info['countAll']    = $countAll;
            $info['countResult'] = $games->count();

            if ($games->count() > 0) {
                $results['ok']    = true;
                $results['info']  = $info;
                $results['items'] = $games->map(function ($game) {
                    $data = [
                        'game_id' => $game->id,
                        'url'     => route('games.single', $game->slug),
                        'name'    => [
                            'en' => $game->name,
                            'fa' => $game->faName, // nullable
                        ],
                        'excerpt'   => $game->excerpt(),
                        'thumbnail' => getImage($game->gamePictures, 0, '*'),
                        'createdAt' => [
                            'timestamps' => strtotime($game->created_at),
                            'en'         => $game->created_at,
                            'fa'         => \verta($game->created_at)->format('Y/n/j'),
                        ],
                        'consoles' => $game->consoles()->get()->map(function ($console) {
                            return [
                                'name' => [
                                    'en' => $console->name,
                                    'fa' => $console->faName,
                                ],
                                'icon'        => $console->icon,
                                'description' => $console->description,
                            ];
                        }),
                        'tags'       => array_column(iterator_to_array($game->tags()->get()), 'name'),
                        'categories' => $game->categories()->get()->map(function ($category) {
                            return [
                                'category_id' => $category->id,
                                'name'        => $category->name,
                                'url'         => route('games.category', $category->slug),
                            ];
                        }),
                    ];
                    return $data;
                });
            } else {
                $results['ok']   = false;
                $results['err']  = "بازی ای یافت نشد";
                $results['info'] = $info;
            }
        }
        return $results;
    }

    public static function single($game_id, Request $request): array
    {
        $validations = [
            'limit'        => ['nullable', 'string', 'min:1', 'max:50'],
            'page'         => ['nullable', 'integer', 'min:1'],
            'order'        => ['nullable', 'string', 'in:DESC,desc,ASC,asc'],
            'competitions' => ['nullable', 'boolean'],
            'users'        => ['nullable', 'boolean'],
            'posts'        => ['nullable', 'boolean'],
            'game_id'      => ['required', 'string', new isPublshed(Game::class)],
        ];
        $results   = [];
        $validator = Validator::make(array_merge($request->all(), ['game_id' => $game_id]), $validations);
        if ($validator->fails()) {
            $error          = $validator->messages()->first();
            $results['ok']  = false;
            $results['err'] = $error;
        } else {
            // Default Values
            $limit           = is_null($request->limit) ? 4 : $request->limit;
            $page            = is_null($request->page) ? 1 : $request->page;
            $order           = is_null($request->order) ? 'DESC' : $request->order;
            $getCompetitions = is_null($request->competitions) ? false : (bool)$request->competitions;
            $getUsers        = is_null($request->users) ? false : (bool)$request->users;
            $getPosts        = is_null($request->posts) ? false : (bool)$request->posts;
            $offset          = ($page - 1) * $limit;

            $game = Game::find($game_id);

            $results['ok']   = true;
            $results['item'] = [
                'game_id' => $game->id,
                'url'     => route('games.single', $game->slug),
                'name'    => [
                    'en' => $game->name,
                    'fa' => $game->faName, // nullable
                ],
                'excerpt'   => $game->excerpt(),
                'content'   => $game->content,
                'thumbnail' => getImage($game->gamePictures, 0, '*'),
                'createdAt' => [
                    'timestamps' => strtotime($game->created_at),
                    'en'         => $game->created_at,
                    'fa'         => \verta($game->created_at)->format('Y/n/j'),
                ],
                'consoles' => $game->consoles()->get()->map(function ($console) {
                    return [
                        'name' => [
                            'en' => $console->name,
                            'fa' => $console->faName,
                        ],
                        'icon'        => $console->icon,
                        'description' => $console->description,
                    ];
                }),
                'tags'       => array_column(iterator_to_array($game->tags()->get()), 'name'),
                'categories' => $game->categories()->get()->map(function ($category) {
                    return [
                        'category_id' => $category->id,
                        'name'        => $category->name,
                        'url'         => route('games.category', $category->slug),
                    ];
                }),
            ];

            //Competitions
            if ($getCompetitions) {
                $competitions = $game->competitions()
                    ->where('publish', '1')
                    ->where('is_public', '1')
                    ->orderBy('created_at', $order)
                    ->skip($offset)
                    ->take($limit)
                    ->get();

                $results['item']['competitions'] = $competitions->map(function ($competition) {
                    $creator = $competition->creator();
                    $game    = $competition->game();
                    $data    = [
                        'competition_id' => $competition->id,
                        'url'            => route('competition.single', $competition->slug),
                        'title'          => $competition->title,
                        'excerpt'        => $competition->excerpt(),
                        'thumbnail'      => $competition->competitionPicture,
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
                        'level'    => competitionLevelCalculation($competition),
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
                        'entryPrice'        => $competition->entry_price         > 0 ? $competition->entry_price : "رایگان",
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
            }

            //Posts
            if ($getPosts) {
                $posts = $game->relatedPosts()
                    ->where('publish', '1')
                    ->orderBy('created_at', $order)
                    ->skip($offset)
                    ->take($limit)
                    ->get();

                $results['item']['posts'] = $posts->map(function ($post) {
                    return [
                        'post_id'   => $post->id,
                        'url'       => route('blog.single', $post->slug),
                        'thumbnail' => getImage($post->postPictures, 0, '*'),
                        'title'     => $post->title,
                        'excerpt'   => $post->excerpt(),
                        'readTime'  => estimatedReadingTime($post->content),
                        'createdAt' => [
                            'timestamps' => strtotime($post->created_at),
                            'en'         => $post->created_at,
                            'fa'         => \verta($post->created_at)->format('Y/n/j'),
                        ],
                        'categories' => $post->categories()->get()->map(function ($category) {
                            return [
                                'category_id' => $category->id,
                                'name'        => $category->name,
                                'url'         => route('blog.category', $category->slug),
                            ];
                        }),
                        'tags' => array_column(iterator_to_array($post->tags()->get()), 'name'),
                    ];
                });
            }

            //get Users by ranking
            if ($getUsers) {
                $ranks = Meta::where('key', 'Game_Rank_' . $game->id)
                    ->orderBy('value', $order)
                    ->skip($offset)
                    ->take($limit)
                    ->get();
                $results['item']['users'] = $ranks->map(function ($rank) {
                    $user = $rank->user()->first();
                    return [
                        'id'          => $user->id,
                        'url'         => route('users.profile', $user->username),
                        'displayName' => $user->displayName(),
                        'avatar'      => $user->avatar(),
                        'gameSkills'  => $user->gameSkills(),
                        'username'    => $user->username,
                        'status'      => Str::limit($user->status, User::ABOUT_EXCERPT_LENGTH),
                        'rankAtGame'  => $rank->value,
                    ];
                });
            }
        }
        return $results;
    }
}
