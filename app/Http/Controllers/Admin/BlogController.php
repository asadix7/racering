<?php

namespace App\Http\Controllers\Admin;

use App\Events\UserTaged;
use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Game;
use App\Models\Options;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Events\PostUserTaged;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $allCategories = Category::whereHas('blogPosts')->get();

        $activeSlider = (int) $request->activeSlider ?? -1;
        $cat_id = (int) $request->cat_id ?? 0;
        $title  = $request->key          ?? 0;

        $limit = config('app.admin.pagination_limit');
        //Search





        $posts = BlogPost::query();

        if (!empty($title)) {
            $posts->where('title', 'LIKE', "%{$title}%");
        }
        if ($activeSlider >=0 ) {
            $posts->where('active_slider',"=", $activeSlider);
        }

        if (!empty($cat_id)) {
            $posts->whereHas('categories', function ($query) use ($cat_id) {
                $query->where('category_id', $cat_id);
                $query->where('categorizable_type', "BlogPost");
            });
        }


        $posts = $posts->orderBy('id', 'DESC')->paginate($limit)->withQueryString();


        return view('admin.blog.blog_posts', compact('posts', 'allCategories'));
    }
    public function add()
    {
        $categories       = [];
        $parentCategories = Category::where('parent_id', null)->where('type', morphName(BlogPost::class))->get();
        foreach ($parentCategories as $parent) {
            $categories[] = getChildList($parent->id);
        }
        $uploadOptions = json_decode(Options::firstWhere('key', 'blogPostPictures')->value, true);
        $games         = Game::all();

        return view('admin.blog.edit_blog_post', ['categories' => $categories, 'uploadOptions' => $uploadOptions, 'games' => $games]);
    }
    public function store(Request $request)
    {
        $request->validate([
            'title'          => 'required|string|max:255',
            'slug'           => 'required|string|unique:blog_posts|min:1|max:255',
            'publish'        => 'required|numeric|in:0,1',
            'relatedGames'   => 'nullable|array',
            'relatedGames.*' => 'integer',
        ]);



        $post = new BlogPost();

        //Set Name Or Title
        $post->title = $request['title'];

        //Set Publish Status
        $post->publish = $request['publish'];

        $post->user_tags       = $request['user_tags']       ?? null;
        $post->active_comments = $request['active_comments'] ?? 0;
        $post->active_slider = $request['active_slider'] ?? 0;
        $post->has_video     = $request['has_video'] ?? 0;

        //Set Slug
        $post->slug = slugify($request['slug']);

        //Set Excerpt
        if (empty($request['excerpt'])) {
            if (!empty($request['content'])) {
                $post->excerpt = Str::limit(BlogPost::plainText($request['content']), BlogPost::EXCERPT_LENGTH);
            }
        } else {
            $post->excerpt = $request['excerpt'];
        }

        //Set Content Body
        $post->content = $request['content'];

        //Images Validation
        $options           = json_decode(Options::firstWhere('key', 'blogPostPictures')->value, true);
        $gallery           = json_decode($request['gallery'], true);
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
        $post->postPictures = $validatedPictures;

        //Set Creator ID
        $post->user_id = auth()->id();

        $post->save();

        if ($post->publish == 1) {
            event(new PostUserTaged($post));
        }

        //Attach Categories
        if (is_array($request['categories'])) {
            foreach ($request['categories'] as $category_id) {
                $category = Category::where('type', morphName(BlogPost::class))->where('id', $category_id);
                if (!is_null($category)) {
                    $post->categories()->attach([$category->first()->id]);
                }
            }
        }

        //Attach Tags
        $this->attachTagToBlog($post,$request);


        //Attach Related Games
        if (!empty($request->relatedGames)) {
            foreach ($request->relatedGames as $game_id) {
                $game = Game::find($game_id);
                if (!is_null($game)) {
                    $post->relatedGames()->attach([$game->id]);
                }
            }
        }

        //Redirect To Edit Page
        return Redirect::route("admin.blog.post.edit", $post->id)->with('statusType', 'success')->with('statusMessage', 'با موفقیت ایجاد شد');
    }
    public function edit($id)
    {
        $post = BlogPost::find($id);
        if (is_null($post)) {
            return Redirect::route('admin.blog.posts');
        }
        $categories       = [];
        $parentCategories = Category::where('parent_id', null)->where('type', morphName(BlogPost::class))->get();
        foreach ($parentCategories as $parent) {
            $categories[] = getChildList($parent->id);
        }
        $uploadOptions = json_decode(Options::firstWhere('key', 'blogPostPictures')->value, true);
        $games         = Game::all();
        $relatedGames = $post->relatedGames()->get()->pluck('id');
        return view('admin.blog.edit_blog_post', ['post' => $post, 'categories' => $categories,

            'uploadOptions' => $uploadOptions, 'edit' => true, 'games' => $games, 'relatedGames' => $relatedGames]);
    }
    public function update(Request $request, $id)
    {
        $post = BlogPost::find($id);
        if (is_null($post)) {
            return back();
        }


        $request['slug'] = slugify($request['slug']);
        $validator       = [
            'title'          => 'required|string|max:255',
            'publish'        => 'required|numeric|in:0,1',
            'relatedGames'   => 'nullable|array',
            'relatedGames.*' => 'integer',
        ];

        //Delete And Redirect
        if ($request->has('delete')) {
            $post->delete();
            return Redirect::route('admin.blog.posts')->with('statusType', 'success')->with('statusMessage', 'با موفقیت حذف شد');
        }

        //Set Slug
        if ($post->slug != $request['slug']) {
            $validator['slug'] = 'required|unique:blog_posts|min:1|max:255';
        }
        $validated       = $request->validate($validator);
        $post->slug      = $request['slug'];
        $post->user_tags = $request['user_tags'] ?? null;
        //Set Publish Status
        $post->publish = $request['publish'];

        //Set Name
        $post->title = $request['title'];



        $post->active_comments = $request['active_comments'] ?? 0;
        $post->active_slider = $request['active_slider'] ?? 0;
        $post->has_video     = $request['has_video'] ?? 0;




        //Set Excerpt
        if (empty($request['excerpt'])) {
            if (!empty($request['content'])) {
                $post->excerpt = Str::limit(BlogPost::plainText($request['content']), BlogPost::EXCERPT_LENGTH);
            }
        } else {
            $post->excerpt = $request['excerpt'];
        }

        //Set Content Body
        $post->content = $request['content'];


        //Images Validation
        $options           = json_decode(Options::firstWhere('key', 'blogPostPictures')->value, true);
        $gallery           = json_decode($request['gallery'], true);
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


        $post->postPictures = $validatedPictures;

        $post->save();



        //Reattach Categories
        $post->categories()->detach();
        if (is_array($request['categories'])) {
            foreach ($request['categories'] as $category_id) {
                $category = Category::where('type', morphName(BlogPost::class))->where('id', $category_id);
                if (!is_null($category)) {
                    $post->categories()->attach([$category->first()->id]);
                }
            }
        }

        //ReAttach Tags

        $this->attachTagToBlog($post,$request);




        if ($post->publish == 1) {
            event(new PostUserTaged($post));
        }

        //ReAttach Related Games
        $post->relatedGames()->detach();
        if (!empty($request->relatedGames)) {
            foreach ($request->relatedGames as $game_id) {
                $game = Game::find($game_id);
                if (!is_null($game)) {
                    $post->relatedGames()->attach([$game->id]);
                }
            }
        }

        return back()->with('statusType', 'success')->with('statusMessage', 'با موفقیت ویرایش شد');
    }
    public function categories()
    {
        $results = [];
        $parents = Category::where('type', morphName(BlogPost::class))->where('parent_id', null)->get();
        foreach ($parents as $parent) {
            $results[] = getChildList($parent->id);
        }
        return view('admin.game_categories', ['results' => $results, 'ajaxUrl' => route('admin.blog.categories.update')]);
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
                $category->type      = morphName(BlogPost::class);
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
            $parents = Category::where('type', morphName(BlogPost::class))->where('parent_id', null)->get();
            foreach ($parents as $parent) {
                $results[] = getChildList($parent->id);
            }
            return ['ok' => true, 'result' => $results];
        }
        return ['ok' => false];
    }


    private function oldTagManage($post, $tags)
    {
        foreach ($tags as $tag_name) {
            $tag = Tag::firstWhere('name', $tag_name);
            if (!is_null($tag)) {
                $post->tags()->attach([$tag->id]);
            } else {
                $tag       = new Tag();
                $tag->name = $tag_name;
                $post->tags()->save($tag);
            }
        }

    }

    private function attachTagToBlog($post, Request $request)
    {

        $post->tags()->detach();
        $tags = !is_null($request->tags) ? explode(',', $request['tags']) : [];

        //$this->oldTagManage($post,$tags);
        $validTags = Tag::whereIn('id', $tags)->pluck('id')->toArray();
        foreach ($validTags as $tag_id) {
            $post->tags()->attach($tag_id);
        }


    }

}
