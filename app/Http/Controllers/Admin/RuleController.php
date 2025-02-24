<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Rule;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;

class RuleController extends Controller
{
    public function index(Request $request)
    {
        $limit = config('app.admin.pagination_limit');
        //Search
        $search = $request->q;
        if (!is_null($search)) {
            $rules = Rule::where(function ($query) use ($search) {
                $query->where('title', 'LIKE', "%$search%")
                    ->orWhere('slug', 'LIKE', "%$search%")
                    ->orWhere('content', 'LIKE', "%$search%");
            })->orderBy('id', 'DESC')->paginate($limit);
        } else {
            $rules = Rule::orderBy('id', 'DESC')->paginate($limit);
        }
        $statusMessages = [0 => 'پیش نویس', 1 => 'انتشار'];
        if ($rules->currentPage() != 1 && $rules->count() == 0) {
            return Redirect::route('admin.rules');
        } else {
            return view('admin.rules', ['rules' => $rules, 'ajaxUrl' => route('admin.rules.update'), 'statusMessages' => $statusMessages]);
        }
    }
    public function updateRules(Request $request)
    {
        $validations = [
            'id'      => ['nullable', 'integer'],
            'title'   => ['required', 'string', 'max:500'],
            'content' => ['nullable', 'string'],
            'slug'    => ['nullable', 'string', 'max:255'],
            'tags'    => ['nullable', 'string'],
            'status'  => ['required', 'in:0,1'],
            'delete'  => ['required', 'boolean'],
        ];

        //check id exists if not null or if want to delete
        if (!is_null($request->id) || (bool)$request->delete) {
            $validations['id'] = ['required', 'integer', 'exists:rules'];
        }

        //content required if want to publish
        if ($request->status == 1) {
            $validations['content'] = ['required', 'string'];
        }

        //question optional if want to delete
        if ((bool)$request->delete) {
            $validations['title'] = ['nullable', 'string', 'max:500'];
        }

        $validator = Validator::make($request->all(), $validations);

        if ($validator->fails()) {
            $errors = $validator->messages();
            return [
                'ok'  => false,
                'err' => $errors,
            ];
        } else {
            // make new or update Rule
            if (is_null($request->id)) {
                $rule = new Rule();
            } else {
                $rule = Rule::find($request->id);
            }

            //delete Rule
            if ((bool)$request->delete) {
                $rule->delete();
                return ['ok' => true, 'msg' => 'با موفقیت حذف شد'];
            }

            $rule->title = $request->title;

            //generate slug if is null
            if (is_null($request->slug)) {
                for ($i = 1;true;$i++) {
                    $slug = slugify($request->title);
                    if (is_null(Rule::firstWhere('slug', $slug))) {
                        break;
                    } else {
                        $request->title .= $i;
                    }
                }
            } else {
                $slug = slugify($request->slug);
                if ($rule->slug !== $slug) {
                    if (!is_null(Rule::firstWhere('slug', $slug))) {
                        return [
                            'ok'  => false,
                            'err' => ['slug' => ['اسلاگ وارد شده تکراری است']],
                        ];
                    }
                }
            }
            $rule->slug    = $slug;
            $rule->content = $request->get('content');
            $rule->user_id = auth()->id();
            $rule->status  = $request->get('status');

            if (!is_null($request->get('id'))) {
                $rule->update();
            } else {
                $rule->save();
            }

            //ReAttach Tags
            $rule->tags()->detach();
            $tags = !is_null($request->tags) ? explode(',', $request->tags) : [];
            foreach ($tags as $tag_name) {
                $tag = Tag::firstWhere('name', $tag_name);
                if (!is_null($tag)) {
                    $rule->tags()->attach([$tag->id]);
                } else {
                    $tag       = new Tag();
                    $tag->name = $tag_name;
                    $rule->tags()->save($tag);
                }
            }
            return ['ok' => true, 'result' => $rule];
        }
    }
}
