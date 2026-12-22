<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Console;
use App\Models\Game;
use App\Models\Category;
use App\Models\Options;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class GameController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }
    public function index(Request $request)
    {
        $limit = config('app.admin.pagination_limit');

        //Search
        $cat_id = (int) $request->cat_id ?? 0;
        $title  = $request->key          ?? 0;

        $allCategories = Category::whereHas('games')->get();



        $games = Game::query();

        if (!empty($title)) {
            $games->where('name', 'LIKE', "%{$title}%")
            ->orWhere('faName', 'LIKE', "%{$title}%");
        }

        if (!empty($cat_id)) {
            $games->whereHas('categories', function ($query) use ($cat_id) {
                $query->where('category_id', $cat_id);
                $query->where('categorizable_type', "Game");
            });
        }


        $games = $games->orderBy('id', 'DESC')->paginate($limit);


        return view('admin.games', ['games' => $games, 'allCategories' => $allCategories]);
    }
    public function add()
    {
        $categories       = [];
        $parentCategories = Category::where('parent_id', null)->where('type', morphName(Game::class))->get();
        foreach ($parentCategories as $parent) {
            $categories[] = getChildList($parent->id);
        }
        $uploadOptions = json_decode(Options::firstWhere('key', 'gamePictures')->value, true);
        $consoles      = Console::all();
        return view('admin.edit_games', ['categories' => $categories, 'uploadOptions' => $uploadOptions, 'consoles' => $consoles]);
    }
    public function store(Request $request)
    {
        $validated = $request->validate([
           'title'       => 'required|string|max:255',
           'fa_name'     => 'nullable|string|max:255',
            'slug'       => 'required|string|unique:games|min:1|max:255',
            'publish'    => 'required|integer|in:0,1',
            'teams_enabled' => 'sometimes|boolean',
            'winRank'    => 'required|integer|min:0|max:10',
            'loseRank'   => 'required|integer|min:0|max:10',
            'drawRank'   => 'required|integer|min:0|max:10',
            'excerpt'    => 'nullable|string',
            'consoles'   => 'nullable|array',
            'categories' => 'nullable|array',
            'tags'       => 'nullable|string',
        ]);

        $game = new Game();

        //Set Name Or Title
        $game->name   = $request->get('title');
        $game->faName = $request->get('fa_name');

        //Set Publish Status
        $game->publish = $request->get('publish');

        if (array_key_exists('teams_enabled', $validated)) {
            $game->teams_enabled = (bool) $validated['teams_enabled'];
        }

        //Set Slug and Validate
        $game->slug = slugify($request->get('slug'));

        //Set Excerpt
        if (empty($request->get('excerpt'))) {
            if (!empty($request->get('content'))) {
                $game->excerpt = Str::limit(strip_tags($request->get('content')), Game::EXCERPT_LENGTH);
            }
        } else {
            $game->excerpt = $request->get('excerpt');
        }

        //Set Content Body
        $game->content = $request->get('content');



        //Images Validation
        $options           = json_decode(Options::firstWhere('key', 'gamePictures')->value, true);
        $gallery           = json_decode($request->get('gallery'), true);
        $validatedPictures = [];
        if (is_array($gallery) && count($gallery) > 0) {
            $counter = 1;
            foreach ($gallery as $index => $picture) {
                foreach ($picture as $key => $path) {
                    if ($key == "options" || isImage($path)) {
                        $validatedPictures[$index][$key] = $path;
                    }
                }
                $counter++;
                if ($options['maxCount'] <= $counter) {
                    break;
                }
            }
        }
        $game->gamePictures = $validatedPictures;

        //Set Rank
        $game->rankingData = [
            'win'  => $request->get('winRank'),
            'lose' => $request->get('loseRank'),
            'draw' => $request->get('drawRank'),
        ];

        //Set Creator ID
        $game->user_id = auth()->id();

        $game->save();

        //Set Rules
        $rules             = $game->meta()->firstOrNew(['key' => 'defaultRules']);
        $rules->metable_id = $game->id;
        $rules->value      = $request->get('rules');
        $rules->save();


        //Attach Categories
        if (is_array($request->get('categories'))) {
            foreach ($request->get('categories') as $category_id) {
                $category = Category::where('type', morphName(Game::class))->find($category_id);
                if (!is_null($category)) {
                    $game->categories()->attach([$category->id]);
                }
            }
        }

        //Attach Tags
        if (!empty($request->get('tags'))) {
            $tags = explode(',', $request->get('tags'));
            foreach ($tags as $tag_name) {
                $tag = Tag::firstWhere('name', $tag_name);
                if (!is_null($tag)) {
                    $game->tags()->attach([$tag->id]);
                } else {
                    $tag       = new Tag();
                    $tag->name = $tag_name;
                    $game->tags()->save($tag);
                }
            }
        }

        //ReAttach Consoles
        $game->consoles()->detach();
        if (is_array($request->get('consoles'))) {
            foreach ($request->get('consoles') as $console_id) {
                $console = Console::find($console_id);
                if (!is_null($console)) {
                    $game->consoles()->attach($console->id);
                }
            }
        }

        //Redirect To Edit Page
        return Redirect::route("admin.games.edit", $game->id)->with('statusType', 'success')->with('statusMessage', 'با موفقیت ایجاد شد');
    }
    public function edit($id)
    {
        $game = Game::find($id);
        if (is_null($game)) {
            return Redirect::route('admin.games.all');
        }

        $categories       = [];
        $parentCategories = Category::where('parent_id', null)->where('type', morphName(Game::class))->get();
        foreach ($parentCategories as $parent) {
            $categories[] = getChildList($parent->id);
        }
        $uploadOptions = json_decode(Options::firstWhere('key', 'gamePictures')->value, true);
        $consoles      = Console::all();
        return view('admin.edit_games', ['game' => $game, 'categories' => $categories, 'uploadOptions' => $uploadOptions, 'edit' => true, 'consoles' => $consoles]);
    }
    public function update($id, Request $request)
    {
        $game = Game::find($id);
        if (is_null($game)) {
            return back();
        }

        $request->slug = slugify($request->get('slug'));
        $validator     = [
            'title'      => 'required|string|max:255',
            'fa_name'    => 'nullable|string|max:255',
            'publish'    => 'required|integer|in:0,1',
            'teams_enabled' => 'sometimes|boolean',
            'winRank'    => 'required|integer|min:0|max:10',
            'loseRank'   => 'required|integer|min:0|max:10',
            'drawRank'   => 'required|integer|min:0|max:10',
            'excerpt'    => 'nullable|string',
            'consoles'   => 'nullable|array',
            'categories' => 'nullable|array',
            'tags'       => 'nullable|string',
        ];

        //Delete And Redirect
        if ($request->has('delete')) {
            $game->delete();
            return Redirect::route('admin.games.all')->with('statusType', 'success')->with('statusMessage', 'با موفقیت حذف شد');
        }

        //Set Slug and Validate
        if ($game->slug != $request->get('slug')) {
            $validator['slug'] = 'required|unique:games|min:1|max:255';
        }
        $validated  = $request->validate($validator);
        $game->slug = $request->get('slug');

        //Set Publish Status
        $game->publish = $request->get('publish');

        if (array_key_exists('teams_enabled', $validated)) {
            $game->teams_enabled = (bool) $validated['teams_enabled'];
        }

        //Set Name
        $game->name   = $request->get('title');
        $game->faName = $request->get('fa_name');

        //Set Excerpt
        if (empty($request->get('excerpt')) && !empty($request->get('content'))) {
            $game->excerpt = Str::limit(strip_tags($request->get('content')), Game::EXCERPT_LENGTH);
        } else {
            $game->excerpt = $request->get('excerpt');
        }

        //Set Content Body
        $game->content = $request->get('content');

        //Set Rules
        $rules        = $game->meta()->firstOrNew(['key' => 'defaultRules']);
        $rules->value = $request->get('rules');
        $rules->save();


        //Images Validation
        $options           = json_decode(Options::firstWhere('key', 'gamePictures')->value, true);
        $gallery           = json_decode($request->get('gallery'), true);
        $validatedPictures = [];
        if (is_array($gallery) && count($gallery) > 0) {
            $counter = 1;
            foreach ($gallery as $index => $picture) {
                foreach ($picture as $key => $path) {
                    if ($key == "options" || isImage($path)) {
                        $validatedPictures[$index][$key] = $path;
                    }
                }
                $counter++;
                if ($options['maxCount'] <= $counter) {
                    break;
                }
            }
        }
        $game->gamePictures = $validatedPictures;

        //Set Rank
        $game->rankingData = [
            'win'  => $request->get('winRank'),
            'lose' => $request->get('loseRank'),
            'draw' => $request->get('drawRank'),
        ];

        $game->save();

        //Reattach Categories
        $game->categories()->detach();
        if (is_array($request->get('categories'))) {
            foreach ($request->get('categories') as $category_id) {
                $category = Category::where('type', morphName(Game::class))->find($category_id);
                if (!is_null($category)) {
                    $game->categories()->attach([$category->id]);
                }
            }
        }

        //ReAttach Tags
        $game->tags()->detach();
        $tags = !is_null($request->get('tags')) ? explode(',', $request->get('tags')) : [];
        foreach ($tags as $tag_name) {
            $tag = Tag::firstWhere('name', $tag_name);
            if (!is_null($tag)) {
                $game->tags()->attach([$tag->id]);
            } else {
                $tag       = new Tag();
                $tag->name = $tag_name;
                $game->tags()->save($tag);
            }
        }

        //ReAttach Consoles
        $game->consoles()->detach();
        if (is_array($request->get('consoles'))) {
            foreach ($request->get('consoles') as $console_id) {
                $console = Console::find($console_id);
                if (!is_null($console)) {
                    $game->consoles()->attach($console->id);
                }
            }
        }

        return back()->with('statusType', 'success')->with('statusMessage', 'با موفقیت ویرایش شد');
    }
    public function categories()
    {
        $results = [];
        $parents = Category::where('type', morphName(Game::class))->where('parent_id', null)->get();
        foreach ($parents as $parent) {
            $results[] = getChildList($parent->id);
        }
        return view('admin.game_categories', ['results' => $results, 'ajaxUrl' => route('admin.games.categories.update')]);
    }
    public function manageCategories(Request $request)
    {
        if ($request->action == "delete") { // حذف دسته بندی
            if (!is_null(Category::find($request->id))) {
                $childs = getChildList($request->id);
                foreach ($childs as $child) {
                    Category::find($child['id'])->delete();
                }
                return ['ok' => true];
            }
        } elseif ($request->action == "update" or $request->action == "create") { // ویرایش و ساخت دسته بندی جدید
            if ($request->action == "update") {
                $category            = Category::find($request->id);
                $validations['slug'] = ['required', 'max:255', 'min:1'];
            } else {
                $category            = new Category();
                $category->type      = morphName(Game::class);
                $validations['slug'] = ['required', 'max:255', 'min:1'];
                //Unique Validation
                $notUnique = !is_null(Category::where('slug', slugify($request->slug))->firstWhere('type', $category->type));
                if ($notUnique) {
                    return [
                        'ok'  => false,
                        'err' => ['slug' => ['نامک وارد شده تکراری است']],
                    ];
                }
            }
            $category->slug = $request->slug = slugify($request->slug);

            $category->name      = $request->name;
            $validations['name'] = ['required', 'max:255', 'min:1'];

            if ($request->parent_id > 0 && !is_null(Category::find($request->parent_id))) {
                $category->parent_id      = $request->parent_id;
                $validations['parent_id'] = ['required', 'min:1'];
            } else {
                $category->parent_id = null;
            }

            $category->description      = $request->description;
            $validations['description'] = ['max:255'];

            $validator = Validator::make($request->all(), $validations);
            if ($validator->fails()) {
                $errors = $validator->messages();
                return [
                    'ok'  => false,
                    'err' => $errors,
                ];
            } else {
                $category->save();
                return ['ok' => true];
            }
        } elseif ($request->action == 'relist') { //Listing Categories
            $results = [];
            $parents = Category::where('type', morphName(Game::class))->where('parent_id', null)->get();
            foreach ($parents as $parent) {
                $results[] = getChildList($parent->id);
            }
            return ['ok' => true, 'result' => $results];
        }
        return ['ok' => false];
    }
    public function consoles()
    {
        $consoles = Console::all();
        return view('admin.game_consoles', ['consoles' => $consoles, 'ajaxUrl' => route('admin.games.consoles.update')]);
    }
    public function manageConsoles(Request $request)
    {
        if ($request->action == "delete") { // حذف دسته بندی
            if (!is_null(Console::find($request->id))) {
                Console::find($request->id)->delete();
                return ['ok' => true];
            }
        } elseif ($request->action == "update" or $request->action == "create") { // ویرایش و ساخت دسته بندی جدید
            if ($request->action == "update") {
                $console             = Console::find($request->id);
                $validations['slug'] = ['required', 'max:255', 'min:1'];
            } else {
                $console             = new Console();
                $validations['slug'] = ['required', 'max:255', 'min:1', 'unique:consoles'];
            }

            $console->slug = slugify($request->slug);

            $console->name       = $request->name;
            $validations['name'] = ['required', 'max:255', 'min:1'];

            $console->faName     = $request->faName;
            $validations['name'] = ['required', 'max:255', 'min:1'];

            $console->description       = $request->description;
            $validations['description'] = ['nullable', 'max:255'];

            $console->icon       = $request->icon;
            $validations['icon'] = ['nullable', 'max:255'];

            $validator = Validator::make($request->all(), $validations);
            if ($validator->fails()) {
                $errors = $validator->messages();
                return [
                    'ok'  => false,
                    'err' => $errors,
                ];
            } else {
                $console->save();
                return ['ok' => true];
            }
        } elseif ($request->action == 'relist') { //Listing Consoles
            $consoles = Console::all();
            return ['ok' => true, 'result' => $consoles];
        }
        return ['ok' => false];
    }
}
