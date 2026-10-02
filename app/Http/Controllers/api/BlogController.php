<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Options;
use App\Models\ReportComment;
use App\Models\Tweet;
use App\Models\User;
use App\Rules\Filtering;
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
            'page'  => ['nullable', 'integer'],
        ]);

        $postsPerPage = config('app.theme.blog.postsPerPage', 11);

        $categories = Category::where('type', morphName(BlogPost::class))
            ->withCount('blogPosts')
            ->orderByDesc('blog_posts_count')
            ->get();

        $selectedCategories = $categories->whereIn('id', config('app.theme.blog.selectedCategories', []));
        $searchSorts = [
            'latest'  => 'جدیدترین ها',
            'popular' => 'محبوب ترین ها',
            'oldest'  => 'قدیمی ترین ها',
        ];

        $blogSliders = BlogPost::where('active_slider', '1')->get();
        $settingSliders = config('app.theme.sliders.blog', []);

        foreach ($blogSliders as $blogSlider) {
            $settingSliders[] = [
                "picture" => getImage($blogSlider->postPictures, 0, 'lg-thumb'),
                "title" => $blogSlider->title,
                "url" => route('api.blog.single', $blogSlider->slug),
                "description" => $blogSlider->excerpt,
                "headingPicture" => null,
                "buttons" => null,
                "icon" => null,
                "sponsors" => [],
            ];
        }

        $isSliderActive = count($settingSliders) > 0;

        if ($request->hasAny(['page', 's', 'category_id', 'sort', 'game_id'])) {
            $posts = $this->loadPageWithFilters($request, $postsPerPage);

            return response()->json([
                'sliderActive' => $isSliderActive,
                'sliders'      => $settingSliders,
                'sortOptions'  => $searchSorts,
                'categories'   => $categories,
                'selectedCategories' => $selectedCategories,
                'posts'        => $posts->items(),
                'pagination'   => [
                    'current_page' => $posts->currentPage(),
                    'last_page'    => $posts->lastPage(),
                    'total'        => $posts->total(),
                ]
            ]);
        }

        $latestPosts   = BlogPost::where('publish', '1')->latest()->paginate($postsPerPage);
        $showPostsFrom = $categories->whereIn('id', config('app.theme.blog.showPostsFrom', []));
        $popularPosts  = BlogPost::where('publish', '1')
            ->withCount('comments')
            ->orderByDesc('comments_count')
            ->take(4)
            ->get();

        return response()->json([
            'sliderActive' => $isSliderActive,
            'sliders'      => $settingSliders,
            'sortOptions'  => $searchSorts,
            'categories'   => $categories,
            'selectedCategories' => $selectedCategories,
            'latestPosts'  => $latestPosts->items(),
            'showPostsFrom'=> $showPostsFrom,
            'popularPosts' => $popularPosts,
            'pagination'   => [
                'current_page' => $latestPosts->currentPage(),
                'last_page'    => $latestPosts->lastPage(),
                'total'        => $latestPosts->total(),
            ]
        ]);
    }

    public function single($slug)
    {
        $post = BlogPost::where('publish', '1')->with('tags')->firstWhere('slug', $slug);
        if (!$post) {
            return response()->json(['error' => 'Post not found'], 404);
        }

        visits($post)->seconds(60)->increment();

        $categories = $post->categories->modelKeys();
        $suggestions = BlogPost::whereHas('categories', function ($q) use ($categories) {
            $q->whereIn('categories.id', $categories);
        })
            ->where('publish', '1')
            ->where('id', '<>', $post->id)
            ->withCount('likes')
            ->orderByDesc('likes_count')
            ->take(5)
            ->get();

        $rate = null;
        $saved = false;
        if (Auth::check()) {
            $rateRecord = $post->likes()->firstWhere(['user_id' => auth()->id(), 'action' => 'rate']);
            if ($rateRecord) $rate = $rateRecord->value;
            $saved = $post->likes()->firstWhere(['user_id' => auth()->id(), 'action' => 'save']) ? true : false;
        }

        $thumbnail = str_contains($post->thumbnail()->url('lg-thumb'), "default-thumbnail") ?
            getImage($post->postPictures, 0, 'lg-thumb') :
            $post->thumbnail()->url('lg-thumb');

        $commentsActivate = (bool) optional(Options::firstWhere('key', 'commentsActivate'))->value;

        return response()->json([
            'post'            => $post,
            'tags'            => $post->tags,
            'suggestions'     => $suggestions,
            'rate'            => $rate,
            'saved'           => $saved,
            'thumbnail'       => !empty($thumbnail) ? url($thumbnail) : null,
            'commentActivate' => $commentsActivate
        ]);
    }

    public function comments($slug, Request $request)
    {
        $post = BlogPost::where('publish', 1)->where('slug', $slug)->firstOrFail();
        if ($post->active_comments == 1) {
            return response()->json(['ok' => false, 'msg' => 'امکان ثبت نظر برای این مقاله امکان پذیر نیست']);
        }

        $validated = $request->validate([
            'sort' => ['nullable', 'string', 'in:latest,oldest,popular'],
            'page' => ['nullable', 'integer', 'min:1'],
            'did'  => ['nullable', 'integer'],
        ]);

        $comments = $post->comments()->where('publish', 1)->whereNull('parent_id');
        $countAll = $comments->count();

        $highlightedComment = null;
        $attachedCommentId = (int) $request->get('did', 0);

        if ($attachedCommentId) {
            $highlightedComment = $post->comments()->where('publish', 1)->where('id', $attachedCommentId)->first();
            if ($highlightedComment) {
                $comments->where('id', '!=', $attachedCommentId);
                if ($countAll > 1) {
                    $countAll--;
                }
            }
        }

        switch ($request->get('sort')) {
            case 'oldest': $comments->oldest(); break;
            case 'popular': $comments->withCount('likes')->orderByDesc('likes_count'); break;
            default: $comments->latest();
        }

        $page = $request->get('page', 1);
        $limit = 5;
        $offset = ($page - 1) * $limit;
        $comments->skip($offset)->take($limit);

        $commentItems = $comments->get()->map(fn($comment) => $comment->data());

        $items = [];
        if ($page == 1 && $highlightedComment) {
            $items[] = $highlightedComment->data();
        }
        $items = array_merge($items, $commentItems->toArray());

        return response()->json([
            'ok' => true,
            'data' => [
                'items'    => $items,
                'countAll' => $countAll,
                'hasMore'  => $countAll > $page * $limit
            ]
        ]);
    }

    public function newComment($slug, Request $request)
    {
        $post = BlogPost::where('publish', '1')->firstWhere('slug', $slug);
        if (!$post) {
            return response()->json(['ok' => false, 'msg' => 'پست یافت نشد'], 404);
        }

        $validator = Validator::make($request->all(), [
            'title'       => ['nullable', 'string', 'max:255', new Filtering()],
            'content'     => ['nullable', 'string', 'max:1024', new Filtering()],
            'parent_id'   => ['nullable', 'integer', 'exists:comments,id'],
            'user_tags'   => ['sometimes', 'array'],
            'user_tags.*' => [Rule::exists(User::class, 'username')],
        ]);

        $validator->sometimes('title', 'required_without:content', fn($input) => empty($input->content));
        $validator->sometimes('content', 'required_without:title', fn($input) => empty($input->title));

        if ($validator->fails()) {
            return response()->json(['ok' => false, 'msg' => $validator->messages()->first()]);
        }

        try {
            $user = auth()->user();
            if ($request->has('parent_id') && Comment::find($request->get('parent_id'))->depth() >= self::COMMENTS_MAX_DEPTH) {
                return response()->json(['ok' => false, 'msg' => 'این دیدگاه قابل پاسخدهی نمیباشد']);
            }

            $userTags = $request->get('userTags', []);
            $confirmation = config('app.comments.autoConfirm');

            $comment = $post->comments()->create([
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

            return response()->json([
                'ok'   => true,
                'msg'  => $confirmation ? 'کامنت شما با موفقیت ارسال شد' : 'کامنت شما ارسال شد و پس از تایید قابل نمایش خواهد بود',
                'item' => $comment->data()
            ]);

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'msg' => $e->getMessage()]);
        }
    }
    public function deleteComment(Request $request, int $commentID)
    {
        $comment = Comment::find($commentID);
        if (!$comment || !$comment->canDelete()) {
            return response()->json(['ok' => false, 'msg' => 'امکان حذف برای شما نیست']);
        }

        try {
            $comment->delete();
            return response()->json(['ok' => true, 'msg' => 'با موفقیت انجام شد']);
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'msg' => $e->getMessage()]);
        }
    }

    public function reportComment(Request $request)
    {
        $itemId = (int) $request->get('id');
        $type = $request->get('type', 'Comment');

        switch ($type) {
            case 'Comment': $modelClass = Comment::class; break;
            case 'Tweet': $modelClass = Tweet::class; break;
            default: return response()->json(['ok' => false, 'msg' => 'نوع گزارش نامعتبر است']);
        }

        $item = $modelClass::find($itemId);
        if (!$item) {
            return response()->json(['ok' => false, 'msg' => 'آیتم مورد نظر یافت نشد']);
        }

        $existingReport = ReportComment::where([
            'reportable_type' => $modelClass,
            'reportable_id'   => $itemId,
            'user_id'         => auth()->id()
        ])->first();

        if ($existingReport) {
            return response()->json(['ok' => false, 'msg' => 'گزارش شما قبلا ثبت شده است']);
        }

        ReportComment::create([
            'user_id'         => auth()->id(),
            'reportable_type' => $modelClass,
            'reportable_id'   => $itemId,
            'message'         => request()->get('message'),
        ]);

        return response()->json(['ok' => true, 'msg' => 'با موفقیت ثبت شد']);
    }

}
