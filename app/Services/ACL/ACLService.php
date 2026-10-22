<?php

namespace App\Services\ACL;


use App\Enums\UserTypes;
use App\Models\ACL\Permission;
use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Exceptions\RoleDoesNotExist;
use Spatie\Permission\Models\Role;


class ACLService
{

    public function __construct() {

    }

    public function getList(){
        return $this->getAllRoles();
    }

    public function getAllRoles(){
        $roles = Role::all();
        return $roles;
    }


    public function store(Request $request){

        $role = Role::create(['name' => $request->name]);

    }

    public function deleteItem(int $roleID)
    {
        $role =  $this->findRoleById($roleID)->first();
        return  $role->delete();
    }

    public function findOrCreateCategory(Request $request)
    {
        if ($request->action == 'update') {
            return Role::find($request->id);
        }
        $role = new Role();
        return $role;

    }

    public function getRolePermissions(int $roleID)
    {
        return  $this->findRoleById($roleID)->first();

    }

    public function findRoleById(int $roleID)
    {
        return Role::query()->where("id",$roleID)->with(["permissions"]);
    }


    public function getAllPermissions()
    {
        return Permission::with('privilege')->get();

    }

    public function syncPermissionsToRole(int $roleId, array $permissionIds)
    {
        $role =  $this->findRoleById($roleId)->first();
        $permissions =$this->getSelectedPermission($permissionIds);


        return  $role->syncPermissions($permissions);

    }

    private function getSelectedPermission(array $permissions)
    {
        return Permission::query()->whereIn("id",$permissions)->get();
    }

    public function assignRoleToUser(int $userId, int $roleId)
    {
        $user = User::findOrFail($userId);
        $role = $this->getRole($roleId);
        return $user->assignRole($role->name);
    }

    public function getRole($roleId){
       return Role::findOrFail($roleId);
    }

    function syncRolesToUsers(array $roleIds, ?array $userIds)
    {
        $roles = Role::whereIn('id', $roleIds)->get();

        foreach ($roles as $role) {
            $currentUsers = $role->users;
            foreach ($currentUsers as $user) {
                $user->removeRole($role);
                if (!in_array($user->id, $userIds ?? []) && $user->fresh()->roles()->count() === 0
                    && $user->type == UserTypes::ADMIN->value) {
                    $user->type = UserTypes::USER->value;
                    $user->save();
                }
            }
            if (!empty($userIds)) {
                $newUsers = User::whereIn('id', $userIds)->get();
                foreach ($newUsers as $user) {
                    $user->assignRole($role);
                }
            }
        }

        return true;
    }

    function getUserAllRolesAndAllPermissions(User $user){
        $userData = [
            'roles' => $user->roles->pluck('name'),
            'permissions' => $user->getAllPermissions()->pluck('name'),
        ];

        dd($userData);
    }






}