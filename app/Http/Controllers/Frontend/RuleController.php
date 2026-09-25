<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Rule;
use Illuminate\Http\Request;

class RuleController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            's' => ['nullable', 'string', 'max:255'],
        ]);
        $limit    = config('app.faq.pagination_limit');
        $rules    = Rule::where('status', '1'); // Published
        $allRules = $rules->get();
        if (!$rules->count()) {
            abort(404);
        }
        if ($request->has('s')) {
            $search = $request->get('s');
            $rules->where(function ($query) use ($search) {
                $query->where('title', 'LIKE', "%$search%")
                    ->orWhere('slug', 'LIKE', "%$search%")
                    ->orWhere('content', 'LIKE', "%$search%");
            });
            $passData['search'] = $search;
        }
        $rules->latest();

        $passData = [
            'rules'    => $rules->take($limit)->get(),
            'allRules' => $allRules,
            'countAll' => $rules->count(),
            'limit'    => $limit,
            'page'     => 1,
        ];
        return view('frontend.rules', $passData);
    }
    public function ajax(Request $request)
    {
        $request->validate([
            'page'   => ['required', 'integer', 'min:1'],
            'search' => ['nullable', 'string', 'max:255'],
            'limit'  => ['nullable', 'integer', 'min:1', "max:" . config('app.faq.pagination_limit')],
        ]);
        $limit = $request->has('limit') ? $request->get('limit') : config('app.faq.pagination_limit');
        $page  = $request->page;
        $skip  = $page * $limit - $limit;

        $rules = Rule::where('status', '1'); // Published

        // search query
        if ($request->has('search')) {
            $search = $request->get('search');
            $rules->where(function ($query) use ($search) {
                $query->where('title', 'LIKE', "%$search%")
                    ->orWhere('slug', 'LIKE', "%$search%")
                    ->orWhere('content', 'LIKE', "%$search%");
            });
        }

        $rules->latest();

        return [
            'countAll' => $rules->count(),
            'items'    => $rules->skip($skip)->take($limit)->get()->map(function ($item) {
                return [
                    'title'   => $item->title,
                    'excerpt' => $item->excerpt(),
                    'content' => $item->content,
                    'url'     => $item->url(),
                ];
            }),
        ];
    }
    public function single($slug)
    {
        $rulePost = Rule::where('status', '1')->firstWhere('slug', $slug);
        if (is_null($rulePost)) {
            abort(404);
        }
        $allRules = Rule::where('status', '1')->get();
        return view('frontend.rule', [
            'rulePost' => $rulePost,
            'allRules' => $allRules,
        ]);
    }
}
