<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Support\Facades\Redirect;

class EventController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        if (!config('events_enabled')) {
            abort(403);
        }
    }
    public function index()
    {
        $limit = config('app.admin.pagination_limit');
        //Search
        $query = request()->q;
        if (!empty($query)) {
            $col    = 'title';
            $events = Event::where($col, 'LIKE', "%{$query}%")->orderBy('id', 'DESC')->paginate($limit);
        } else {
            $events = Event::orderBy('id', 'DESC')->paginate($limit);
        }
        if ($events->currentPage() != 1 && $events->count() == 0) {
            return Redirect::route('admin.events.all');
        } else {
            return view('admin.events', compact('events'));
        }
    }
}
