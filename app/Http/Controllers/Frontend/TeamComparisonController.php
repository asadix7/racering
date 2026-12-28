<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Services\Competition\PublicTeamSportingRead;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class TeamComparisonController extends Controller
{
    public function index(Request $request,PublicTeamSportingRead $read): Response
    {
        abort_unless(config('teams.public_enabled'),404);
        $first = $this->resolve($request->query('first',''));
        $second = $this->resolve($request->query('second',''));
        $error = null;
        $comparison = null;
        if ($first && $second) {
            if ($first->id === $second->id || (int) $first->game_id !== (int) $second->game_id) {
                $error = 'دو تیم متفاوت از یک بازی انتخاب کنید.';
            } else {
                $comparison = $read->compare($first,$second);
            }
        }
        $fragment = $request->header('X-Async-Fragment') === '1';
        return response()->view($fragment ? 'modern.teams.compare.results' : 'modern.teams.compare.index',compact('first','second','comparison','error'))
            ->header('Cache-Control','private, no-store')->header('Vary','X-Async-Fragment')->header('X-Async-Fragment',$fragment ? '1' : '0');
    }

    private function resolve(mixed $value): ?Team
    {
        if ($value === '') return null;
        abort_unless(is_string($value) && preg_match('/\A(?:[0-9A-HJKMNP-TV-Z]{26}|[a-z0-9][a-z0-9_-]{1,28}[a-z0-9])\z/iD',$value),404);
        $column = preg_match('/\A[0-9A-HJKMNP-TV-Z]{26}\z/iD',$value) ? 'public_id' : 'username';
        return Team::query()->publiclyVisible()->where($column,$value)
            ->firstOrFail(['id','public_id','game_id','name','username','avatar_path']);
    }
}
