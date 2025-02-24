<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;

class EventController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }
    public function edit($unique_id)
    {
        return $unique_id;
    }
}
