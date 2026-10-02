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
        $tagData = Tag::query()->with([
            "blogPosts"=>function($query){
                $query->where('publish', 1);
            }
        ])
            ->where('slug', $slug)->first();

        $postsPerPage = config('app.theme.blog.postsPerPage', 11);
     //   $posts = $tag->blogPosts()->where('publish', 1);


        // صفحه‌بندی پست‌ها
        $posts = $tagData->blogPosts()->paginate($postsPerPage);


        return view('frontend.blog-tags', [
            'posts'              => $posts,
            'slug'              => $slug,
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
