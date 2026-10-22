<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Game;
use App\Models\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ThemeOptions extends Controller
{
    public function index()
    {
        $categories   = Category::where('type', morphName(BlogPost::class))->get();
        $themeOptions = json_decode(Options::firstWhere('key', 'themeOptions')->value, true);


        $games = Game::where('publish', '1')->get(['id', 'name', 'faName']);
        return view('admin.themeOptions', [
            'categories' => $categories,
            'options'    => $themeOptions,
            'games'      => $games,
        ]);
    }
    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'selectedCategories'              => ['nullable', 'array'],
            'selectedCategories.*'            => ['required', 'integer'],
            'showPostsFrom'                   => ['nullable', 'array', 'max:3'],
            'showPostsFrom.*'                 => ['required', 'integer'],
            'videoCategory'                   => ['nullable', 'integer'],
            'weCan'                           => ['nullable', 'array'],
            'weCan.*'                         => ['required', 'string', 'max:255'],
            'blogPostsPerPage'                => ['required', 'integer', 'max:50', 'min:4'],
            'sliders'                         => ['nullable', 'array'],
            'sliders.*'                       => ['nullable'],
            'sliders.*.*.picture'             => ['nullable', 'file', 'mimes:jpg,png', 'max:20000'],
            'sliders.*.*.title'               => ['required', 'string', 'max:255'],
            'sliders.*.*.url'                 => ['nullable', 'string'],
            'sliders.*.*.description'         => ['nullable', 'string'],
            'sliders.*.*.sponsors.*.picture'  => ['nullable', 'file', 'mimes:jpg,png', 'max:20000'],
            'sliders.*.*.sponsors.*.name'     => ['nullable', 'string'],
            'sliders.*.*.headingPicture'      => ['nullable', 'file', 'mimes:jpg,png', 'max:20000'],
            'sliders.*.*.icon'                => ['nullable', 'string', 'max:255'],
            'sliders.*.*.buttons'             => ['nullable', 'array'],
            'sliders.*.*.buttons.*.content'   => ['nullable', 'string'],
            'sliders.*.*.buttons.*.icon'      => ['nullable', 'string'],
            'sliders.*.*.buttons.*.url'       => ['nullable', 'string'],
            'blogHeaderSlogan'                => ['nullable', 'string', 'max:255'],
            'banners'                         => ['nullable', 'array'],
            'banners.*.picture'               => ['nullable', 'file', 'mimes:jpg,png', 'max:20000'],
            'banners.*.url'                   => ['nullable', 'string'],
            'banners.*.active'                => ['nullable', 'string', 'in:on,off'],
            'about'                           => ['nullable', 'array'],
            'about.head'                      => ['nullable', 'array'],
            'about.awards'                    => ['nullable', 'array'],
            'about.team'                      => ['nullable', 'array'],
            'competitionsPostPerPage'         => ['nullable', 'integer', 'min:1'],
            'home.howWorks'                   => ['nullable', 'array', 'max:6'],
            'home.howWorks.*.icon'            => ['nullable', 'string'],
            'home.howWorks.*.title'           => ['nullable', 'string', 'max:255'],
            'home.howWorks.*.button'          => ['nullable', 'string', 'max:255'],
            'home.howWorks.*.url'             => ['nullable', 'string'],
            'home.howWorks.*.description'     => ['nullable', 'string', 'max:255'],
            'home.support.url'                => ['nullable', 'string'],
            'home.support.icon'               => ['nullable', 'string', 'max:255'],
            'home.support.description'        => ['nullable', 'string', 'max:255'],
            'home.support.chats'              => ['nullable', 'array'],
            'home.support.chats.*.text'       => ['nullable', 'string'],
            'home.support.chats.*.is_support' => ['nullable', 'boolean'],
            'home.brackets.description'       => ['nullable', 'string'],
            'home.brackets.first-caption'     => ['nullable', 'string', 'max:255'],
            'home.brackets.second-caption'    => ['nullable', 'string', 'max:255'],
            'home.brackets.showBracketOf'     => ['nullable', 'string', 'max:255'],
            'home.brackets.lists'             => ['nullable', 'array', 'max:3'],
            'home.brackets.lists.*.title'     => ['nullable', 'string', 'max:255'],
            'home.brackets.lists.*.items'     => ['nullable', 'array', 'max:10'],
            'home.brackets.lists.*.items.*'   => ['nullable', 'string', 'max:255'],
            'home.bestPlayers.from'           => ['nullable', 'array', 'max:8'],
            'home.bestPlayers.from.*'         => ['nullable', 'integer', 'exists:games,id'],
            'home.sponsors.*.name'            => ['nullable', 'string', 'max:255'],
            'home.sponsors.*.url'             => ['nullable', 'string'],
            'home.sponsors.*.picture'         => ['nullable', 'file', 'mimes:jpg,png', 'max:20000'],
            'popularGames.*.title'            => ['nullable', 'string', 'max:255'],
            'popularGames.*.url'              => ['nullable', 'string'],
            'popularGames.*.icon'             => ['nullable', 'file', 'mimes:jpg,png', 'max:20000'],
            'popularGames.*.picture'          => ['nullable', 'file', 'mimes:jpg,png', 'max:20000'],
            'statistics'                      => ['nullable', 'array', 'max:6'],
            'statistics.*.title'              => ['nullable', 'string', 'max:255'],
            'statistics.*.icon'               => ['nullable', 'string', 'max:255'],
            'statistics.*.count'              => ['nullable', 'integer'],
        ]);

        $results = [];
        if ($validator->fails()) {
            $results['ok']  = false;
            $results['err'] = $validator->messages();
            return $results;
        }

        $results['ok'] = true;
        $options       = Options::firstWhere('key', 'themeOptions');
        $themeOptions  = json_decode($options->value, true);

        //weCan Text
        $themeOptions['weCan'] = $request->has('weCan') ? $request->weCan : [];

        //selected Categories
        $themeOptions['blog']['selectedCategories'] = $request->has('selectedCategories') ? $request->selectedCategories : [];

        //show Posts From Categories
        $themeOptions['blog']['showPostsFrom'] = $request->has('showPostsFrom') ? $request->showPostsFrom : [];

        //video category
        $themeOptions['blog']['videoCategory'] = $request->filled('videoCategory') ? (int) $request->videoCategory : null;

        //blog Posts per Page
        $themeOptions['blog']['postsPerPage'] = $request->has('blogPostsPerPage') ? $request->blogPostsPerPage : [];

        //Sliders
        $themeOptions['sliders'] = collect($request->sliders)->map(function ($slider, $slider_id) use ($themeOptions) {
            return collect($slider)->map(function ($slide, $slide_id) use ($slider_id, $themeOptions) {
                $slide = collect($slide);
                if ($slider_id == 'home') {
                    $width  = 773; // px
                    $height = 442; // px
                } else {
                    $width  = 1500; // px
                    $height = 442; // px
                }
                //Heading Picture
                return [
                    'picture'        => cropper($slide->get('picture'), $width, $height, @$themeOptions['sliders'][$slider_id][$slide_id]['picture']),
                    'title'          => $slide->get('title'),
                    'url'            => $slide->get('url'),
                    'description'    => $slide->get('description'),
                    'headingPicture' => cropper($slide->get('headingPicture'), 323, 75, @$themeOptions['sliders'][$slider_id][$slide_id]['headingPicture']),
                    'buttons'        => $slide->get('buttons'),
                    'icon'           => $slide->get('icon'),
                    'sponsors'       => !$slide->has('sponsors') ? [] : collect($slide->get('sponsors'))->map(function ($sponsor, $sponsor_id) use ($themeOptions, $slide_id, $slider_id) {
                        $sponsor = collect($sponsor);
                        return [
                            'picture' => cropper($sponsor->get('picture'), 65, 76, @$themeOptions['sliders'][$slider_id][$slide_id]['sponsors'][$sponsor_id]['picture']),
                            'name'    => $sponsor->get('name'),
                            'url'     => $sponsor->get('url'),
                        ];
                    })->values()->toArray(),
                ];
            })->values()->toArray();
        })->toArray();

        // blogHeaderSlogan
        $themeOptions['blog']['headerSlogan'] = $request->blogHeaderSlogan;

        // Banners
        $themeOptions['banners'] = collect($request->banners)->map(function ($section, $section_id) use ($themeOptions) {
            return collect($section)->map(function ($banner, $banner_id) use ($section_id, $themeOptions) {
                $banner  = collect($banner);
                $options = collect($themeOptions['banners'][$section_id][$banner_id]);
                return [
                    'active'  => ($banner->get('active') == 'on'), // Banner Visibility Status
                    'picture' => cropper($banner->get('picture'), $options->get('w'), $options->get('h'), $options->get('picture')), // Banner Image Url
                    'url'     => $banner->get('url'), // Banner Image Url
                    'w'       => $options->get('w'), //Banner Width
                    'h'       => $options->get('h'), //Banner Height
                ];
            })->toArray();
        })->toArray();

        //About Us - Head
        $about                                           = collect($request->about);
        $head                                            = collect($about->get('head'));
        $themeOptions['about']['head']['title']          = $head->get('title');
        $themeOptions['about']['head']['first-caption']  = $head->get('first-caption');
        $themeOptions['about']['head']['second-caption'] = $head->get('second-caption');
        $themeOptions['about']['head']['logo']           = cropper($head->get('logo'), 329, 117, @$themeOptions['about']['head']['logo']);

        //About Us - Awards
        if ($about->has('awards')) {
            $themeOptions['about']['awards'] = collect($about->get('awards'))->map(function ($award, $award_id) use ($themeOptions) {
                $award = collect($award);
                return [
                    'picture'     => cropper($award->get('picture'), 94, 213, @$themeOptions['about']['awards'][$award_id]['picture']),
                    'title'       => $award->get('title'),
                    'description' => $award->get('description'),
                ];
            })->values()->toArray();
        } else {
            $themeOptions['about']['awards'] = [];
        }

        //About Us - Our Team
        if ($about->has('team')) {
            $themeOptions['about']['team'] = collect($about->get('team'))->map(function ($teammate, $teammate_id) use ($themeOptions) {
                $teammate = collect($teammate);
                $socials  = collect($teammate->get('socials'));
                return [
                    'picture'  => cropper($teammate->get('picture'), 262, 363, @$themeOptions['about']['team'][$teammate_id]['picture']),
                    'name'     => $teammate->get('name'),
                    'position' => $teammate->get('position'),
                    'socials'  => [
                        'instagram' => $socials->get('instagram'),
                        'linkedin'  => $socials->get('linkedin'),
                    ],
                ];
            })->values()->toArray();
        } else {
            $themeOptions['about']['team'] = [];
        }

        if ($request->has('competitionsPostPerPage')) {
            $themeOptions['competitions']['postPerPage'] = $request->get('competitionsPostPerPage');
        }

        //Home - howWorks
        $themeOptions['home']['howWorks'] = collect(@$request->get('home')['howWorks'])->map(function ($item) {
            $item = collect($item);
            return [
                'title'       => $item->get('title'),
                'icon'        => $item->get('icon'),
                'button'      => $item->get('button'),
                'url'         => $item->get('url'),
                'description' => $item->get('description'),
            ];
        })->values()->toArray();

        //Home - Support Section
        $support = [
            'url'         => @$request->home['support']['url'],
            'icon'        => @$request->home['support']['icon'],
            'description' => @$request->home['support']['description'],
        ];

        $support['chats'] = collect(@$request->home['support']['chats'])->map(function ($item) use ($themeOptions) {
            return [
                'is_support' => isset($item['is_support']) ? (bool)$item['is_support'] : 0,
                'text'       => @$item['text'],
            ];
        })->values()->toArray();
        $themeOptions['home']['support'] = $support;

        //Home - popular Games
        $themeOptions['home']['popularGames'] = collect($request->popularGames)->map(function ($item, $item_id) use ($themeOptions) {
            $item = collect($item);
            return [
                'title'   => $item->get('title'),
                'url'     => $item->get('url'),
                'icon'    => cropper($item->get('icon'), 105, 105, @$themeOptions['home']['popularGames'][$item_id]['icon']),
                'picture' => cropper($item->get('picture'), 375, 461, @$themeOptions['home']['popularGames'][$item_id]['picture']),
            ];
        })->values()->toArray();

        //Home - Brackets
        $competition_id = Str::replace('AT', '', Str::upper(@$request->home['brackets']['showBracketOf']));

        $brackets = [
            'description'    => @$request->home['brackets']['description'],
            'first-caption'  => @$request->home['brackets']['first-caption'],
            'second-caption' => @$request->home['brackets']['second-caption'],
            'showBracketOf'  => $competition_id,
            'lists'          => collect(@$request->home['brackets']['lists'])->map(function ($list) {
                return [
                    'title' => @$list['title'],
                    'items' => collect(@$list['items'])->reject(function ($item) {
                        return is_null($item);
                    })->values()->toArray(),
                ];
            })->values()->toArray(),
        ];
        $themeOptions['home']['brackets'] = $brackets;


        // Home - bestPlayers
        $themeOptions['home']['bestPlayers']['from'] = (array)@$request->home['bestPlayers']['from'];


        // Home - StatisticsReports
        $statisticsDisplayStatus =  isset($request->home["statisticsDisplayStatus"]) ? 1 : 0 ;
        $themeOptions['home']['statisticsDisplayStatus'] = $statisticsDisplayStatus;
        $themeOptions['home']['statisticsReports'] = $request->home["statisticsReports"];





        // Home - Sponsors
        $themeOptions['home']['sponsors'] = collect(@$request->home['sponsors'])->map(function ($sponsor, $sponsor_id) use ($themeOptions) {
            $sponsor = collect($sponsor);
            return [
                'name'    => $sponsor->get('name'),
                'picture' => cropper($sponsor->get('picture'), 82, 82, @$themeOptions['home']['sponsors'][$sponsor_id]['picture']),
                'url'     => $sponsor->get('url'),
            ];
        })->values()->toArray();

        // Home - Statistics
        $themeOptions['home']['statistics'] = collect(@$request->home['statistics'])->map(function ($stat) {
            $stat = collect($stat);
            return [
                'title' => $stat->get('title'),
                'icon'  => $stat->get('icon'),
                'count' => $stat->get('count'),
            ];
        })->values()->toArray();

        $themeOptions['proaccount']['text'] = $request->MakeProDescription;


        $options->value = json_encode($themeOptions);
        $options->save();

        //Cache new configs
        Artisan::call('config:cache');

        return $results;
    }
}
