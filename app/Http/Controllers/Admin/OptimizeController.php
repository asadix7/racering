<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Artisan;

class OptimizeController extends Controller
{
    public function index()
    {
        $results = [];
        try {
            //reCache All
            Artisan::call('optimize');
            $results['ok'] = true;
        } catch (\Exception $e) {
            $results['ok'] = false;
        }
        return $results;
    }
}
