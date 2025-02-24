<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class MenuController extends Controller
{
    public function index()
    {
        $results = [];
        $parents = Menu::where('parent_id', null)->get();
        foreach ($parents as $parent) {
            $results[] = getSubMenu($parent->id);
        }
        return view('admin.lists', ['results' => $results, 'ajaxUrl' => route('admin.menus.update')]);
    }
    public function update(Request $request)
    {
        if ($request->action == "update" or $request->action == "create") { // ویرایش و ساخت فهرست جدید
            if ($request->action == "update") {
                $menu = Menu::find($request->id);
            } else {
                $menu          = new Menu();
                $menu->user_id = auth()->id();
                //Unique Validation
                $notUnique = !is_null(Menu::firstWhere('menu_id', Str::slug($request->menu_id)));
                if ($notUnique) {
                    return [
                        'ok'  => false,
                        'err' => ['slug' => ['آیدی وارد شده تکراری است']],
                    ];
                }
            }
            if ($request->parent_id == '0') {
                $menu->menu_id          = $request->menu_id = Str::slug($request->menu_id);
                $menu->url              = null;
                $validations['menu_id'] = ['required', 'string', 'max:255', 'min:3'];
            } else {
                $menu->url          = URL::to($request->url);
                $menu->menu_id      = null;
                $validations['url'] = ['required', 'min:1'];
            }
            $menu->name = $request->name;
            if ($request->parent_id > 0 && !is_null(Menu::find($request->parent_id))) {
                $menu->parent_id          = $request->parent_id;
                $validations['parent_id'] = ['required', 'min:1'];
            } else {
                $menu->parent_id = null;
            }
            $validations['name'] = ['required', 'string', 'max:255', 'min:1'];
            $validator           = Validator::make($request->all(), $validations);
            if ($validator->fails()) {
                $errors = $validator->messages();
                return [
                    'ok'  => false,
                    'err' => $errors,
                ];
            } else {
                $menu->save();
                return ['ok' => true];
            }
        } elseif ($request->action == "delete") { // حذف فهرست
            if (!is_null(Menu::find($request->id))) {
                $childs = getSubMenu($request->id);
                foreach ($childs as $child) {
                    Menu::find($child['id'])->delete();
                }
                return ['ok' => true];
            }
        } elseif ($request->action == 'relist') { //Listing
            $results = [];
            $parents = Menu::where('parent_id', null)->get();
            foreach ($parents as $parent) {
                $results[] = getSubMenu($parent->id);
            }
            return ['ok' => true, 'result' => $results];
        }
        Artisan::call('cache:clear');
        return ['ok' => false];
    }
}
