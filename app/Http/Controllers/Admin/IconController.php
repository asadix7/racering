<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

class IconController extends Controller
{
    // icon
    public function index()
    {
        return [
            'icons' => config('app.admin.icons'),
        ];
    }
}
