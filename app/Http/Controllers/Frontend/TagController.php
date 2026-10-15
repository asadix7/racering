<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Http\Request;

class TagController extends Controller
{
    public function index(Request $request, $slug)
    {
        // دریافت تگ بر اساس `slug`
        $tagData = Tag::query()->where('slug', $slug)->first();
        if (is_null($tagData)) {
            abort(404);
        }

        $postsPerPage = (int) ceil((int) config('app.theme.blog.postsPerPage', 12) / 3) * 3; // 3-column grid: avoid a gap in the last row
     //   $posts = $tag->blogPosts()->where('publish', 1);


        // صفحه‌بندی پست‌ها
        $posts = $tagData->blogPosts()->where('publish', 1)->latest()->paginate($postsPerPage);

        $selectedCategories = Category::where('type', morphName(BlogPost::class))
            ->whereIn('id', config('app.theme.blog.selectedCategories', []))
            ->get();


        return view('frontend.blog-tags', [
            'posts'              => $posts,
            'slug'              => $tagData->name,
            'selectedCategories' => $selectedCategories,
            'suggestedCompetitions' => \App\Models\Competition\Competition::isPublish()->latest()->take(8)->get(),
        ]);

    }

    public function load(Request $request)
    {
        $stmt = $request->get("q");
       return Tag::query()->select('id as value', 'name as text')
            ->when(!empty($stmt), function ($query) use ($stmt) {
                return $query->where('name', 'like', '%' . $stmt . '%');
            })
            ->limit(10)->get();



    }


    // متد برای ایجاد تگ جدید
    public function store(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255|unique:tags,name']);

        $tag = Tag::firstOrCreate(
            ['name' => $request->input('name')],
            ['slug' => slugify($request->input('name'))]
        );

        return response()->json(['id' => $tag->id, 'text' => $tag->name]); // تغییر name به text
    }

    public function loadByIds(Request $request)
    {
        $ids = $request->input('ids', []);
        return Tag::whereIn('id', $ids)->select('id as value', 'name as text')->get();
    }



}
