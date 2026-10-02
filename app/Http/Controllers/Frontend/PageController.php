<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Page;

class PageController extends Controller
{
    public function index($slug)
    {
        $page = Page::where('publish', '1')->firstWhere('slug', $slug);
        if (is_null($page)) {
            abort(404);
        }

        visits($page)->seconds(60)->increment();

        $sections = isJson($page->content) ?
            collect(json_decode($page->content, true)) :
            collect([['title' => $page->title, 'content' => $page->content]]);
        if ($page->is_custom) {
            $response = "";
            foreach ($sections as $section) {
                $response += doShortCodes($section->content);
            }
            return $response;
        } else {
            $importantPages = visits('App\Models\Page')->top(8, [['id', '<>', $page->id], 'publish' => 1]);
            return view('frontend.page', ['page' => $page, 'sections' => $sections, 'importantPages' => $importantPages]);
        }
    }

    public function about()
    {
        return view('frontend.about');
    }
    public function contact()
    {
        return view('frontend.contact');
    }

    public function tariffs()
    {
        return view('frontend.tariffs');

    }
}
