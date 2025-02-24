<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Options;
use App\Models\Page;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;

class PageController extends Controller
{
    public function index()
    {
        $limit = config('app.admin.pagination_limit');
        //Search
        $query = request()->q;

        if (!empty($query)) {
            $pages = Page::where('title', 'LIKE', "%{$query}%")->orderBy('id', 'DESC')->paginate($limit);
        } else {
            $pages = Page::orderBy('id', 'DESC')->paginate($limit);
        }

        if ($pages->currentPage() != 1 && $pages->count() == 0) {
            return Redirect::route('admin.pages.all');
        } else {
            return view('admin.pages', compact('pages'));
        }
    }
    public function add()
    {
        $uploadOptions = json_decode(Options::firstWhere('key', 'pagePictures')->value, true);
        return view('admin.edit_page', ['uploadOptions' => $uploadOptions]);
    }
    public function store(Request $request)
    {
        //check Sections
        if ($request->has('titleSections')) {
            $validator['titleSections']   = 'required|array|min:1';
            $validator['contentSections'] = 'required|array|min:1';
        }

        $request->validate([
            'title'    => 'required|string|max:255',
            'slug'     => 'required|string|unique:pages|min:1|max:255',
            'publish'  => 'required|numeric|in:0,1',
            'useTheme' => 'nullable|string',
        ]);
        $page = new Page();

        //set Name or Title
        $page->title = $request->title;

        //set Section/Content Body
        if ($request->has('titleSections')) {
            if (count($request->titleSections) !== count($request->contentSections)) {
                return back()->with('statusType', 'error')->with('statusMessage', 'مشکلی در سکشن ها پیش آمد');
            }
            $contentData   = [];
            $contentData[] = [
                'title'   => $request['title'],
                'content' => $request['content'],
            ];
            foreach ($request->titleSections as $index => $title) {
                $contentData[] = [
                    'title'   => $title,
                    'content' => $request->contentSections[$index],
                ];
            }
            $page->content = json_encode($contentData);
        } else {
            $page->content = $request['content'];
        }

        //set Custom Status
        $page->is_custom = is_null($request->useTheme);

        //Set Publish Status
        $page->publish = $request['publish'];

        //Set Slug
        $page->slug = slugify($request['slug']);

        //Set Excerpt
        if (empty($request['excerpt'])) {
            if (!empty($request['content'])) {
                $page->excerpt = Str::limit(strip_tags($request['content']), Page::EXCERPT_LENGTH);
            }
        } else {
            $page->excerpt = $request['excerpt'];
        }

        //Images Validation
        $options           = json_decode(Options::firstWhere('key', 'pagePictures')->value, true);
        $gallery           = json_decode($request->gallery, true);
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
        $page->pagePictures = $validatedPictures;

        //Set Creator ID
        $page->user_id = auth()->id();

        $page->save();

        //Attach Tags
        if (!empty($request['tags'])) {
            $tags = explode(',', $request['tags']);
            foreach ($tags as $tag_name) {
                $tag = Tag::firstWhere('name', $tag_name);
                if (!is_null($tag)) {
                    $page->tags()->attach([$tag->first()->id]);
                } else {
                    $tag       = new Tag();
                    $tag->name = $tag_name;
                    $page->tags()->save($tag);
                }
            }
        }

        //Redirect To Edit Page
        return Redirect::route("admin.pages.edit", $page->id)->with('statusType', 'success')->with('statusMessage', 'با موفقیت ایجاد شد');
    }
    public function edit($id)
    {
        $page = Page::find($id);

        if (is_null($page)) {
            return Redirect::route('admin.pages.all');
        }

        $uploadOptions = json_decode(Options::firstWhere('key', 'pagePictures')->value, true);
        return view('admin.edit_page', ['page' => $page, 'uploadOptions' => $uploadOptions, 'edit' => true]);
    }
    public function update(Request $request, $id)
    {
        $page = Page::find($id);
        if (is_null($page)) {
            return back();
        }

        $request['slug'] = slugify($request['slug']);
        $validator       = [
            'title'    => 'required|string|max:255',
            'publish'  => 'required|numeric|in:0,1',
            'useTheme' => 'nullable|string',
        ];
        //Delete And Redirect
        if ($request->has('delete')) {
            $page->delete();
            return Redirect::route('admin.pages.all')->with('statusType', 'success')->with('statusMessage', 'با موفقیت حذف شد');
        }

        //check Sections
        if ($request->has('titleSections')) {
            $validator['titleSections']   = 'required|array|min:1';
            $validator['contentSections'] = 'required|array|min:1';
        }

        //Set Slug
        if ($page->slug != $request['slug']) {
            $validator['slug'] = 'required|unique:pages|min:1|max:255';
        }

        $validated  = $request->validate($validator);
        $page->slug = $request['slug'];

        //set Section/Content Body
        if ($request->has('titleSections')) {
            if (count($request->titleSections) !== count($request->contentSections)) {
                return back()->with('statusType', 'error')->with('statusMessage', 'مشکلی در سکشن ها پیش آمد');
            }

            $contentData   = [];
            $contentData[] = [
                'title'   => $request['title'],
                'content' => $request['content'],
            ];
            foreach ($request->titleSections as $index => $title) {
                $contentData[] = [
                    'title'   => $title,
                    'content' => $request->contentSections[$index],
                ];
            }
            $page->content = json_encode($contentData);
        } else {
            $page->content = $request['content'];
        }

        //Set Publish Status
        $page->publish = $request['publish'];

        //Set Name
        $page->title = $request['title'];

        //set Custom Status
        $page->is_custom = (int)is_null($request->useTheme);


        //Set Excerpt
        if (empty($request['excerpt'])) {
            if (!empty($request['content'])) {
                $page->excerpt = Str::limit(strip_tags($request['content']), Page::EXCERPT_LENGTH);
            }
        } else {
            $page->excerpt = $request['excerpt'];
        }

        //Images Validation
        $options           = json_decode(Options::firstWhere('key', 'pagePictures')->value, true);
        $gallery           = json_decode($request->gallery, true);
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
        $page->pagePictures = $validatedPictures;

        $page->save();

        //ReAttach Tags
        $page->tags()->detach();
        $tags = !is_null($request['tags']) ? explode(',', $request['tags']) : [];
        foreach ($tags as $tag_name) {
            $tag = Tag::firstWhere('name', $tag_name);
            if (!is_null($tag)) {
                $page->tags()->attach([$tag->id]);
            } else {
                $tag       = new Tag();
                $tag->name = $tag_name;
                $page->tags()->save($tag);
            }
        }

        return back()->with('statusType', 'success')->with('statusMessage', 'با موفقیت ویرایش شد');
    }
}
