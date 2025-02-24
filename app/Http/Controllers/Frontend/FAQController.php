<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\FAQ;
use App\Rules\api\CategoryValidation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;

class FAQController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            's' => ['nullable', 'string', 'max:255'],
        ]);
        $limit  = config('app.faq.pagination_limit');
        $list   = FAQ::where('status', '2'); // Published
        $search = $request->s;
        if (!is_null($search)) {
            $list->where(function ($query) use ($search) {
                $query->where('question', 'LIKE', "%$search%")
                    ->orWhere('answer', 'LIKE', "%$search%")
                    ->orWhere('slug', 'LIKE', "%$search%");
            });
        }
        $list->orderBy('important', 'DESC') // Important First
        ->orderBy('id', 'DESC');
        $categories = Category::where('type', morphName(FAQ::class))->get();
        $passData   = [
            'list'       => $list->take($limit)->get(),
            'categories' => $categories,
            'countAll'   => $list->count(),
            'limit'      => $limit,
            'page'       => 1,
        ];
        if (!is_null($search)) {
            $passData['search'] = $search;
        }
        return view('frontend.faq-list', $passData);
    }
    public function ajax(Request $request)
    {
        $request->validate([
            'page'        => ['required', 'integer', 'min:1'],
            'category_id' => ['nullable', 'integer', 'min:1', new CategoryValidation(morphName(FAQ::class))],
            'search'      => ['nullable', 'string', 'max:255'],
            'limit'       => ['nullable', 'integer', 'min:1', "max:" . config('app.faq.pagination_limit')],
        ]);
        $limit       = is_null($request->limit) ? config('app.faq.pagination_limit') : $request->limit;
        $page        = $request->page;
        $skip        = $page * $limit - $limit;
        $category_id = $request->category_id;
        $search      = $request->search;

        if (is_null($category_id)) {
            $list = FAQ::where('status', '2'); // Published
        } else {
            $list = Category::find($category_id)
                ->faqs()
                ->where('status', '2'); // Published
        }
        if (!$list->count() > 0) {
            abort(404);
        }
        // search query
        if (!is_null($search)) {
            $list->where(function ($query) use ($search) {
                $query->where('question', 'LIKE', "%$search%")
                    ->orWhere('answer', 'LIKE', "%$search%")
                    ->orWhere('slug', 'LIKE', "%$search%");
            });
        }
        $list->orderBy('important', 'DESC') // Important First
        ->orderBy('id', 'DESC');
        return [
            'countAll' => $list->count(),
            'items'    => $list->skip($skip)->take($limit)->get()->map(function ($item) {
                return [
                    'question' => $item->question,
                    'excerpt'  => $item->excerpt(),
                    'url'      => route('faq.single', $item->slug),
                ];
            }),
        ];
    }
    public function category($slug)
    {
        $category = Category::where('type', morphName(FAQ::class))->firstWhere('slug', $slug);
        if (is_null($category)) {
            abort(404);
        }
        $limit = config('app.faq.pagination_limit');
        $list  = $category->faqs()
            ->where('status', '2') // Published
            ->orderBy('important', 'DESC') // Important First
            ->orderBy('id', 'DESC');
        $categories = Category::where('type', morphName(FAQ::class))->get();
        return view('frontend.faq-list', [
            'list'       => $list->take($limit)->get(),
            'category'   => $category,
            'categories' => $categories,
            'countAll'   => $list->count(),
            'limit'      => $limit,
            'page'       => 1,
        ]);
    }
    public function single($slug)
    {
        $faq = FAQ::where('status', '2')->firstWhere('slug', $slug);
        if (is_null($faq)) {
            abort(404);
        }
        $categories = Category::where('type', morphName(FAQ::class))->get();
        return view('frontend.faq', [
            'faq'        => $faq,
            'categories' => $categories,
        ]);
    }
    public function userQuestions()
    {
        if (!Auth::check()) {
            return Redirect::route('login');
        }
        $categories = Category::where('type', morphName(FAQ::class))->get();
        $list       = auth()->user()->questions()->get();
        return view('frontend.faq-create', [
            'list'       => $list,
            'categories' => $categories,
        ]);
    }
    public function storeQuestion(Request $request)
    {
        if (!Auth::check()) {
            return Redirect::route('login');
        }
        $validator = Validator::make($request->all(), [
            'question' => ['required', 'string', 'max:255'],
        ]);
        if ($validator->fails()) {
            $message = [
                'ok'   => false,
                'text' => $validator->messages()->first(),
            ];
        } else {
            try {
                auth()->user()->questions()->create([
                    'question' => strip_tags($request->question),
                    'status'   => 1,
                ]);
                $message = [
                    'ok'   => true,
                    'text' => 'پرسش با موفقیت ثبت شد',
                ];
            } catch (\Exception $e) {
                $message = [
                    'ok'   => false,
                    'text' => 'مشکلی در ثبت پرسش رخ داد',
                ];
            }
        }
        $categories = Category::where('type', morphName(FAQ::class))->get();
        $list       = auth()->user()->questions()->get();
        return view('frontend.faq-create', [
            'list'       => $list,
            'categories' => $categories,
            'message'    => $message,
        ]);
    }
}
