<?php

namespace App\Models;

use Google\Service\Iam\Permission;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Config;

class Privilege extends Model
{
    use HasFactory;

    public $table      = 'privileges';

    protected $fillable = [
        "name",
        "prefix",
        "uri",
        "label",
        "is_menu",
        "parent_id",
        "priority",
        "method"
    ];


    public function permission(){
        $permissionModel = Config::get('permission.models.permission'); // مدل Permission
        return $this->belongsTo($permissionModel, 'permission_id');
    }



}
