<?php

namespace App\Http\Controllers\Admin\ACL;


use App\Enums\UserTypes;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Game;
use App\Models\User;
use App\Services\ACL\ACLService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class RoleController extends Controller
{
    protected $commandService;
    protected $queryService;

    public function __construct( protected ACLService $ACLService )  {

    }

    public function index(Request $request)
    {
        try {
     //       $reports = $this->queryService->getReports($filterDTO);
           $rows =  $this->ACLService->getList();
            return view('admin.ACL.role.list',
                [
                    'rows' => $rows,
                    'ajaxUrl' => route('admin.groups.categories.update')]
            );

        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function manageCategories(Request $request)
    {
        // Handling different actions
        switch ($request->action) {
            case 'delete':
                return $this->deleteItem($request);

            case 'update':
            case 'create':
                return $this->createOrUpdateItem($request);
            default:
                return ['ok' => false];
        }
    }


    private function deleteItem(Request $request)
    {

        $res =  $this->ACLService->deleteItem($request->id);
        if (!$res) {
            return ['ok' => false, 'err' => ['category' => ['Role not found']]];
        }
        return ['ok' => true];
    }

    private function createOrUpdateItem(Request $request)
    {
        $validations = $this->getCategoryValidationRules($request);
        $ItemRow     = $this->ACLService->findOrCreateCategory($request);

        $ItemRow->name = $request->name;
        $validator = Validator::make($request->all(), $validations);
        if ($validator->fails()) {
            return ['ok' => false, 'err' => $validator->messages()];
        }

        $ItemRow->save();
        return ['ok' => true];
    }

    private function getCategoryValidationRules(Request $request)
    {
        $validations = [
            'name' => ['required', 'max:255', 'min:1'],
            'description' => ['max:255']
        ];
        return $validations;
    }

    public function permissions(Request $request,int $roleID)
    {
        try {

            $AllPermissions =  $this->ACLService->getAllPermissions();
            $roleData =  $this->ACLService->getRolePermissions($roleID);

            $rolePermissions =  $roleData->permissions;


            return view('admin.ACL.permission.list',
                [
                    'permissions' => $AllPermissions,
                    'rolPermissions' => $rolePermissions?->pluck("id")?->toArray(),
                    'roleID' => $roleID,
                    'roleName' => $roleData->name,
                ]
            );

        } catch (\Exception $e) {

            return redirect()->route("admin.groups.list")->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function syncPermissionsToRole(Request $request)
    {
        try {


            $res =  $this->ACLService->syncPermissionsToRole($request->roleId, $request->permission);
            return back()->with('statusType', 'success')->with('statusMessage', 'با موفقیت ویرایش شد');
        } catch (\Exception $e) {

            return back()->withErrors(['error' =>$e->getMessage()]);

        }
    }

    public function adduser(Request $request,int $roleID)
    {
        try {

            $role =  $this->ACLService->getRole($roleID);
            $allUsers =  User::query()->with(["roles"])
                ->where("type", UserTypes::ADMIN->value)->get();
            $roleName  =  $role->name;
            $roleID  =  $role->id;


            return view('admin.ACL.user.add',
                compact("allUsers","role","roleName","roleID")
            );

        } catch (\Exception $e) {

            return redirect()->route("admin.groups.list")->withErrors(['error' => $e->getMessage()]);
        }
    }
    public function syncUserToRole(Request $request)
    {
        try {
            $items = $request->items ?? [];
            $newUsername = trim((string) $request->new_username);
            if ($newUsername !== '') {
                $newUser = User::where('username', $newUsername)->first();
                if (is_null($newUser)) {
                    return back()->withErrors(['error' => 'کاربری با این نام کاربری یافت نشد'])->withInput();
                }
                if ($newUser->type == UserTypes::BANED->value) {
                    return back()->withErrors(['error' => 'کاربر بن شده را نمی‌توان ادمین کرد']);
                }
                if ($newUser->type == UserTypes::USER->value) {
                    $newUser->type = UserTypes::ADMIN->value;
                    $newUser->save();
                }
                $items[] = $newUser->id;
            }
            $res =  $this->ACLService->syncRolesToUsers( [$request->roleId], $items);
            User::query()
                ->where('type', UserTypes::ADMIN->value)
                ->whereNotIn('id', $items)
                ->where('id', '!=', auth()->id())
                ->doesntHave('roles')
                ->update(['type' => UserTypes::USER->value]);
            return back()->with('statusType', 'success')->with('statusMessage', 'با موفقیت ویرایش شد');
        } catch (\Exception $e) {

            return back()->withErrors(['error' =>$e->getMessage()]);
        }
    }



}
