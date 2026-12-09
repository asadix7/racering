<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Competition\Competition;
use App\Models\Comment;
use App\Models\Options;
use App\Models\ReportComment;
use App\Models\Tweet;
use App\Models\User;
use App\Rules\Filtering;
use App\Services\AntiSpamService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Events\UserTaged;

class BlogController extends Controller
{
    const COMMENTS_MAX_DEPTH = 50;

    public function index(Request $request)
    {

        $request->validate([
            'order' => ['nullable', 'string'],
            's'     => ['nullable', 'string'],
            'page'  => ['nullable', 'string'],
        ]);

        $postsPerPage = config()->has('app.theme.blog.postsPerPage') ? config('app.theme.blog.postsPerPage') : 12;
        $categories   = Category::where('type', morphName(BlogPost::class))
            ->withCount('blogPosts')
            ->orderByDesc('blog_posts_count')
            ->get();
        $selectedCategories = $categories->whereIn('id', config('app.theme')['blog']['selectedCategories']);
        $searchSorts        = [
            'latest'  => 'جدیدترین ها',
            'popular' => 'محبوب ترین ها',
            'oldest'  => 'قدیمی ترین ها',
        ];

        $blogSliders  = BlogPost::where('publish', 1)->where('active_slider', '1')->get();
        $settingSliders = config('app.theme.sliders.blog') ?? [] ;

        foreach ($blogSliders as $blogSlider){
            $data =  [
                "picture" => getImage($blogSlider->postPictures, 0, $type = 'lg-thumb'),
                "title" => $blogSlider->title,
                "url" => route('blog.single',$blogSlider->slug),
                "description" => $blogSlider->excerpt,
                "headingPicture" => null,
                "buttons" => null,
                "icon" => null,
                "sponsors" => [],
            ];
            array_push($settingSliders,$data);

        }

        $isSliderActive = count($settingSliders) > 0 ;



        $viewArgs = [
            'isSliderActive'=> $isSliderActive,
            'searchSorts'=> $searchSorts,
            'selectedCategories' => $selectedCategories,
            'blogSliders' => $settingSliders,
            'categories'         => $categories
        ];


        if ($request->hasAny(['page', 's', 'category_id', 'sort', 'game_id'])) {
            $posts = $this->loadPageWithFilters($request, $postsPerPage);

            return view('frontend.blog-archive',
                $viewArgs +
                 [
                  'posts'              => $posts,
                 ]
            );
        }

        // Blog Main Page
        $latestPosts             = BlogPost::where('publish', '1')->latest()->paginate(12);
        $featuredPosts           = BlogPost::where('publish', '1')->where('active_slider', '1')->latest()->take(5)->get();
        $showPostsFrom           = $categories->whereIn('id', config('app.theme')['blog']['showPostsFrom']);
        $popularPosts            = BlogPost::where('publish', '1')->withCount('comments')->orderByDesc('comments_count')->take(4)->get();
        $suggestedCompetitions   = Competition::isPublish()->where('is_public', 1)->latest()->take(8)->get();
        $videoPosts              = BlogPost::videos()->where('publish', '1')->with('categories')->latest()->take(5)->get();
        $videoCategory           = $categories->firstWhere('id', config('app.theme.blog.videoCategory'));


        return view('frontend.blog',
            $viewArgs +
            [
                'showPostsFrom'          => $showPostsFrom,
                'latestPosts'            => $latestPosts,
                'featuredPosts'          => $featuredPosts,
                'popularPosts'           => $popularPosts,
                'suggestedCompetitions'  => $suggestedCompetitions,
                'videoPosts'             => $videoPosts,
                'videoCategory'          => $videoCategory,
            ]
        );


    }
    public function single($slug)
    {
        $data = [];
        $post = BlogPost::where('publish', '1')
            ->with("tags")->firstWhere('slug', $slug);
        if (is_null($post)) {
            abort(404);
        }


        visits($post)->seconds(60)->increment();

        $data['post'] = $post;
        $data['tags'] = $post->tags;


        //get Suggested Posts
        $categories          = $post->categories->modelKeys();
        $data['suggestions'] = BlogPost::whereHas('categories', function ($q) use ($categories) {
            $q->whereIn('categories.id', $categories);
        })->where('publish', '1')
            ->where('id', '<>', $post->id)
            ->withCount('likes')
            ->orderByDesc('likes_count')
            ->take(5)->get();

        if (Auth::check()) {
            if (!is_null($rate = $post->likes()->firstWhere(['user_id' => auth()->id(), 'action' => 'rate']))) {
                $data['rate'] = $rate->value;
            }
            if (!is_null($post->likes()->firstWhere(['user_id' => auth()->id(), 'action' => 'save']))) {
                $data['saved'] = true;
            }
        }
        $thumbnail = str_contains($post->thumbnail()->url('default-thumbnail'), "default-thumbnail") ?
            getImage($post->postPictures, 0, $type = 'default-thumbnail') :
            $post->thumbnail()->url('default-thumbnail');
        //  $post->thumbnail()->url('lg-thumb') sing


        $data['thumbnail']       = !empty($thumbnail) ? url($thumbnail) : null;
        $commentsActivate        = (bool)optional(Options::firstWhere('key', 'commentsActivate'))->value;
        $data['commentActivate'] = $commentsActivate;


        return view('frontend.single-blog', $data);
    }
    public function comments($slug, Request $request)
    {
        $post = BlogPost::query()->where('publish', 1)->where('slug', $slug)->firstOrFail();
        if ($post->active_comments == 1) {
            return response()->json([
                'ok' => false,
                'msg' => 'امکان ثبت نظر برای این مقاله امکان پذیر نیست'
            ]);
        }

        $validated = $request->validate([
            'sort' => ['nullable', 'string', 'in:latest,oldest,popular'],
            'page' => ['nullable', 'integer', 'min:1'],
            'did' => ['nullable', 'integer'],
        ]);

        $comments = $post->comments()->where('publish', 1)->whereNull('parent_id');
        $countAll = $comments->count();

        // پیدا کردن کامنت مشخص شده برای نمایش جداگانه

        $highlightedComment = null;
        $attachedCommentId = (int) $request->get('did', 0);
       // $attachedCommentId = empty($attachedCommentId) ? (int) $request->get('comment') : $attachedCommentId ;


        if ($attachedCommentId) {

            $highlightedComment = $post->comments()->where('publish', 1)->where('id', $attachedCommentId)->first();
            if ($highlightedComment) {
                $comments->where('id', '!=', $attachedCommentId);
                if($countAll>1)
                {
                    $countAll--; // از شمارش کل یک مقدار کم می‌کنیم چون این کامنت جدا نمایش داده خواهد شد
                }
            }
        }

        // مرتب‌سازی براساس گزینه‌های ورودی
        switch ($request->get('sort')) {
            case 'oldest':
                $comments->oldest();
                break;
            case 'popular':
                $comments->withCount('likes')->orderByDesc('likes_count');
                break;
            default:
                $comments->latest();
        }

        // صفحه‌بندی کامنت‌ها
        $page = $request->get('page', 1);
        $limit = 5;
        $showedItems = $page * $limit;
        $offset = $showedItems - $limit;
        $comments->skip($offset)->take($limit);

        // لیست نهایی کامنت‌ها
        $commentItems = $comments->get()->map(function ($comment) {
            /** @var Comment $comment */
            return $comment->data();
        });

        // اضافه کردن کامنت مشخص شده به اول لیست فقط برای صفحه اول
        $result['items'] = [];
        if ($page == 1 && $highlightedComment) {
            $result['items'][] = $highlightedComment->data();
        }
        $result['items'] = array_merge($result['items'], $commentItems->toArray());

        $result['countAll'] = $countAll;
        $result['hasMore'] = $countAll > $showedItems;

        return response()->json($result);
    }

    public function newComment($slug, Request $request)
    {
        $result = [];
        $post   = BlogPost::where('publish', '1')->firstWhere('slug', $slug);
        if (is_null($post)) {
            abort(404);
        }
        $validator = Validator::make($request->all(), [
            'title'       => ['nullable', 'string', 'max:255', new Filtering()],  // Allow 'nullable' for both fields
            'content'     => ['nullable', 'string', 'max:1024', new Filtering()],
            'parent_id'   => ['nullable', 'integer', 'exists:comments,id'],
            'user_tags'   => ['sometimes', 'array'],
            'user_tags.*' => [Rule::exists(User::class, 'username')],
        ]);

        $validator->sometimes('title', 'required_without:content', function ($input) {
            return empty($input->content);
        });

        $validator->sometimes('content', 'required_without:title', function ($input) {
            return empty($input->title);
        });

        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // نمایش اخرین خطا
            return $result;
        }

        $spam = app(AntiSpamService::class)->check('comments', $request, implode('|', [
            $post->id, $request->get('parent_id'), trim((string) $request->get('title')), trim((string) $request->get('content')),
        ]));
        if (!$spam['ok']) return $spam;

        try {
            $user = auth()->user();
            if ($request->has('parent_id') && Comment::firstWhere('id', $request->get('parent_id'))->depth() >= self::COMMENTS_MAX_DEPTH) {
                $result['ok']  = false;
                $result['msg'] = 'این دیدگاه قابل پاسخدهی نمیباشد';
                return $result;
            }

            $userTags = [];
            if ($request->filled('userTags')) {
                $userTags = $request->get('userTags');
            }

            $confirmation = config('app.comments.autoConfirm');
            $result['ok'] = true;

            $comment      = $post->comments()->create([
                'user_id'   => $user->id,
                'parent_id' => $request->get('parent_id'),
                'title'     => $request->get('title'),
                'content'   => strip_tags($request->get('content')),
                'user_tags' => $userTags,
                'publish'   => $confirmation,
            ]);

            if ($confirmation == 1) {
                event(new UserTaged($comment));
            }

            if ($confirmation) {
                $result['msg'] = 'کامنت شما با موفقیت ارسال شد';
            } else {
                $result['msg'] = 'کامنت شما با موفقیت ارسال شد ، پس از تایید قابل نمایش خواهد بود';
            }
            $result['item'] = $comment->data();
            return $result;

        }catch (\Exception $e){
            $result['ok']  = false;
            $result['msg'] = $e->getMessage(); // نمایش اخرین خطا
            return $result;
        }

    }

    public function deleteComment(Request $request, int $commentID)
    {

        $comment =  Comment::query()->find($commentID);
        if (is_null($comment) || !$comment->canDelete()) {
            $result['ok']  = false;
            $result['msg'] = 'امکان حذف برای شما نیست ';
            return $result;
        }
        try {
            $comment->delete();
            $result['ok']  = true;
            $result['msg'] = 'با موفقیت انجام شد';
            return $result;

        }catch (\Exception $e){
            $result['ok']  = false;
            $result['msg'] = $e->getMessage(); // نمایش اخرین خطا
            return $result;
        }

    }



    public function reportComment(Request $request)
    {
        if (!auth()->check()) {
            return response()->json(['ok' => false, 'msg' => 'ابتدا وارد حساب کاربری خود شوید']);
        }

        $itemId = (int) $request->get('id');
        $type = $request->get('type', 'Comment');
        $result = [];

        // Determine the model class based on type
        $modelClass = null;
        switch ($type) {
            case 'Comment':
                $modelClass = Comment::class;
                break;
            case 'Tweet':
                $modelClass = Tweet::class;
                break;
            default:
                return response()->json(['ok' => false, 'msg' => 'نوع گزارش نامعتبر است']);
        }

        // Find the item to report
        $item = $modelClass::find($itemId);

        if (!$item) {
            return response()->json(['ok' => false, 'msg' => 'آیتم مورد نظر یافت نشد']);
        }

        try {
            $existingReport = ReportComment::where([
                'reportable_type' => $modelClass,
                'reportable_id'   => $itemId,
                'user_id'         => auth()->id(),
            ])->first();

            if (!$existingReport) {
                ReportComment::create([
                    'user_id'         => auth()->id(),
                    'reportable_type' => $modelClass,
                    'reportable_id'   => $itemId,
                    'message'         => $request->get('message'),
                ]);
                $result['ok']  = true;
                $result['msg'] = 'با موفقیت ثبت شد';
            } else {
                $result['ok']  = false;
                $result['msg'] = 'گزارش شما قبلا ثبت شده است';
            }
        } catch (\Exception $e) {
            \Log::error('reportComment error: ' . $e->getMessage());
            return response()->json(['ok' => false, 'msg' => 'خطا: ' . $e->getMessage()]);
        }

        return response()->json($result);
    }


    public function category($slug, Request $request)
    {
        $category = Category::where('type', morphName(BlogPost::class))->firstWhere('slug', $slug);
        if (is_null($category)) {
            abort(404);
        }

        $postsPerPage = config()->has('app.theme.blog.postsPerPage') ? config('app.theme.blog.postsPerPage') : 12;
        $categories   = Category::where('type', morphName(BlogPost::class))
            ->withCount('blogPosts')
            ->orderByDesc('blog_posts_count')
            ->get();
        $selectedCategories = $categories->whereIn('id', config('app.theme')['blog']['selectedCategories']);
        $searchSorts        = [
            'latest'  => 'جدیدترین ها',
            'popular' => 'محبوب ترین ها',
            'oldest'  => 'قدیمی ترین ها',
        ];

        $posts = $category->blogPosts()->where('publish', '1');

        //sort results
        if ($request->get('sort') == 'oldest') {
            $posts->oldest();
        } elseif ($request->get('sort') == 'popular') {
            $posts->withCount('comments')->orderByDesc('comments_count');
        } else {
            $posts->latest();
        }

        //Get Data and Paginate
        $posts = $posts->paginate($postsPerPage)->appends(request()->only('sort'));
        return view('frontend.blog-category', [
            'posts'              => $posts,
            'currentCategory'    => $category,
            'categories'         => $categories,
            'selectedCategories' => $selectedCategories,
            'searchSorts'        => $searchSorts,
            'suggestedCompetitions' => Competition::isPublish()->where('is_public', 1)->latest()->take(8)->get(),
        ]);
    }

    public function videos(Request $request)
    {
        $postsPerPage = config()->has('app.theme.blog.postsPerPage') ? config('app.theme.blog.postsPerPage') : 12;
        $categories   = Category::where('type', morphName(BlogPost::class))
            ->withCount('blogPosts')
            ->orderByDesc('blog_posts_count')
            ->get();
        $selectedCategories = $categories->whereIn('id', config('app.theme')['blog']['selectedCategories']);
        $searchSorts        = [
            'latest'  => 'جدیدترین ها',
            'popular' => 'محبوب ترین ها',
            'oldest'  => 'قدیمی ترین ها',
        ];

        $posts = BlogPost::videos()->where('publish', '1');

        if ($request->get('sort') == 'oldest') {
            $posts->oldest();
        } elseif ($request->get('sort') == 'popular') {
            $posts->withCount('comments')->orderByDesc('comments_count');
        } else {
            $posts->latest();
        }

        $posts = $posts->paginate($postsPerPage)->appends(request()->only('sort'));

        return view('frontend.blog-category', [
            'posts'              => $posts,
            'currentCategory'    => new Category(['name' => 'ویدئوها']),
            'categories'         => $categories,
            'selectedCategories' => $selectedCategories,
            'searchSorts'        => $searchSorts,
            'suggestedCompetitions' => Competition::isPublish()->where('is_public', 1)->latest()->take(8)->get(),
        ]);
    }

    private function loadPageWithFilters($request, $postsPerPage)
    {

        $posts = BlogPost::where('publish', '1');
        // Category ID
        if ($request->filled('category_id')) {
            $category_id = $request->get('category_id');
            $posts->whereHas('categories', function ($query) use ($category_id) {
                $query->where('categories.id', $category_id);
            });
        }
        // Game ID
        if ($request->has('game_id')) {
            $game_id = $request->get('game_id');
            $posts->whereHas('relatedGames', function ($query) use ($game_id) {
                $query->where('games.id', $game_id);
            });
        }
        // Search
        if ($request->has('s')) {
            $search = $request->get('s');
            $posts->where(function ($query) use ($search) {
                $query->whereRaw('(title like "%' . $search . '%" or slug like "%' . $search . '%" or excerpt like "%' . $search . '%" or content like "%' . $search . '%")');
                //                    $query->where('title', 'LIKE', "%$search%")
                //                        ->orWhere('slug', 'LIKE', "%$search%")
                //                        ->orWhere('excerpt', 'LIKE', "%$search%")
                //                        ->orWhere('content', 'LIKE', "%$search%");
            });
        }

        //sort results
        if ($request->get('sort') == 'oldest') {
            $posts->oldest();
        }
        elseif ($request->get('sort') == 'popular') {
            $posts->withCount('comments')->orderByDesc('comments_count');
        }
        else {
            $posts->latest();
        }

        //Get Data and Paginate
        $posts = $posts->paginate($postsPerPage)->appends(request()->only('s', 'category_id', 'sort', 'game_id'));
        return $posts ;


    }
}
