<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Competition\Competition;
use App\Models\Message;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    //Get Authenticated User
    private $user;
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $this->user = Auth::user();
            return $next($request);
        });
    }

    public function index()
    {
        //get Suggestion Competitions
        $suggestions = Competition::where(['publish' => 1, 'is_public' => 1])
            ->orderBy('start_at', 'DESC')
            ->withCount('likes')
            ->orderBy('likes_count', 'DESC')
            ->take(2)
            ->get();

        /*
        $receivedChats = $this->user->chatReceived()->withCount(["messages"=>function($query){
            $query->where('seen', Message::UNREAD_MESSAGE);
        }])->get()->sum('messages_count');
        */






        $myCompetitions  = $this->user->competitions()->take(2)->get();
        $myParticipation = $this->user->participations()->with('competition')->take(6)->get();

        return view('frontend.dashboard.dashboard', [
            'user'            => $this->user,
            'myCompetitions'  => $myCompetitions,
            'myParticipation' => $myParticipation,
            'suggestions'     => $suggestions,
        ]);
    }
}
