<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\FAQ;
use App\Models\Tag;
use App\Notifications\User\FAQChangedNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FAQController extends Controller
{
    public function index(Request $request)
    {
        $limit = config('app.admin.pagination_limit');
        //Search
        $search = $request->q;
        if (!is_null($search)) {
            $questions = FAQ::where(function ($query) use ($search) {
                $query->where('question', 'LIKE', "%$search%")
                    ->orWhere('answer', 'LIKE', "%$search%")
                    ->orWhere('slug', 'LIKE', "%$search%");
            })->latest()->paginate($limit);
        } else {
            $questions = FAQ::latest()->orderByRaw('status = 1 DESC')->paginate($limit)->withQueryString();
        }

        $categories       = [];
        $parentCategories = Category::where('parent_id', null)->where('type', morphName(FAQ::class))->get();
        foreach ($parentCategories as $parent) {
            $categories[] = getChildList($parent->id);
        }

        if ($questions->currentPage() != 1 && $questions->count() == 0) {
            return Redirect::route('admin.faq.questions');
        } else {
            return view('admin.faq', ['questions' => $questions, 'categories' => $categories, 'ajaxUrl' => route('admin.faq.update')]);
        }
    }
    public function updateFAQ(Request $request)
    {
        $validations = [
            'id'         => ['nullable', 'integer'],
            'question'   => ['required', 'string', 'max:500'],
            'answer'     => ['nullable', 'string'],
            'slug'       => ['nullable', 'string', 'max:255'],
            'important'  => ['nullable', 'string', 'in:on'],
            'categories' => ['nullable', 'array'],
            'tags'       => ['nullable', 'string'],
            'status'     => ['required', 'in:0,1,2'],
            'delete'     => ['required', 'boolean'],
        ];

        //check id exists if not null or if want to delete
        if (!is_null($request->id) || (bool)$request->delete) {
            $validations['id'] = ['required', 'integer', 'exists:faq'];
        }

        //answer required if want to publish
        if ($request->status == 2) {
            $validations['answer'] = ['required', 'string'];
        }

        //question optional if want to delete
        if ((bool)$request->delete) {
            $validations['question'] = ['nullable', 'string', 'max:500'];
        }

        $validator = Validator::make($request->all(), $validations);

        if ($validator->fails()) {
            $errors = $validator->messages();
            return [
                'ok'  => false,
                'err' => $errors,
            ];
        } else {
            // make new or update FAQ
            if (is_null($request->id)) {
                $faq = new FAQ();
            } else {
                $faq = FAQ::find($request->id);
            }

            //delete FAQ
            if ((bool)$request->delete) {
                $faq->delete();
                return ['ok' => true, 'msg' => 'با موفقیت حذف شد'];
            }

            $faq->question = $request->question;

            //generate slug if is null
            if (is_null($request->slug)) {
                for ($i = 1;true;$i++) {
                    $slug = slugify($request->question);
                    if (is_null(FAQ::firstWhere('slug', $slug))) {
                        break;
                    } else {
                        $request->question .= $i;
                    }
                }
            } else {
                $slug = slugify($request->slug);
                if ($faq->slug !== $slug) {
                    if (!is_null(FAQ::firstWhere('slug', $slug))) {
                        return [
                            'ok'  => false,
                            'err' => ['slug' => ['اسلاگ وارد شده تکراری است']],
                        ];
                    }
                }
            }

            $faq->slug         = $slug;
            $faq->answer       = $request->answer;
            $faq->responder_id = auth()->id();
            $faq->status       = $request->status;
            $faq->important    = $request->important == 'on' ? (int)true : (int)false;

            if (!is_null($request->id)) {
                $faq->update();

                if ($faq->status == FAQ::ACCEPT_STATUS) {
                    Notification::send($faq->sender(), new FAQChangedNotification($faq, $faq->getChanges()));
                }
            } else {
                $faq->save();
            }


            //Reattach Categories
            $faq->categories()->detach();
            if (is_array($request['categories'])) {
                foreach ($request['categories'] as $category_id) {
                    $category = Category::where('type', morphName(FAQ::class))->where('id', $category_id);
                    if (!is_null($category)) {
                        $faq->categories()->attach([$category->first()->id]);
                    }
                }
            }

            //ReAttach Tags
            $faq->tags()->detach();
            $tags = !is_null($request['tags']) ? explode(',', $request['tags']) : [];
            foreach ($tags as $tag_name) {
                $tag = Tag::firstWhere('name', $tag_name);
                if (!is_null($tag)) {
                    $faq->tags()->attach([$tag->id]);
                } else {
                    $tag       = new Tag();
                    $tag->name = $tag_name;
                    $faq->tags()->save($tag);
                }
            }
            return ['ok' => true, 'result' => $faq];
        }
    }
    public function categories()
    {
        $results = [];
        $parents = Category::where('type', morphName(FAQ::class))->where('parent_id', null)->get();
        foreach ($parents as $parent) {
            $results[] = getChildList($parent->id);
        }
        return view('admin.game_categories', ['results' => $results, 'ajaxUrl' => route('admin.faq.categories.update')]);
    }
    public function manageCategories(Request $request): array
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
                $category->type      = morphName(FAQ::class);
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
            $parents = Category::where(['type' => morphName(FAQ::class)])->whereNull('parent_id')->get();
            foreach ($parents as $parent) {
                $results[] = getChildList($parent->id);
            }
            return ['ok' => true, 'result' => $results];
        }
        return ['ok' => false];
    }
}
