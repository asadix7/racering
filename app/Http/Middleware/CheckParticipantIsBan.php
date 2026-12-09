<?php

namespace App\Http\Middleware;

use App\Models\Competition\Competition;
use App\Rules\CheckBanUser;
use Closure;
use Illuminate\Http\Request;

class CheckParticipantIsBan
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user) {
            return $next($request);
        }

        $competitionId = $request->route('id') ?? $request->route('competition_id');
        abort_unless($competitionId, 404);

        $competition = Competition::findOrFail($competitionId);
        if ((new CheckBanUser($competition))->passes('participant', $user)) {
            return $next($request);
        }

        $message = 'شما از این بازی محروم شدید';
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'msg' => $message], 403);
        }

        return back()->withErrors(['error' => $message]);
    }
}
