<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Services\Competition\PublicTeamSportingRead;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;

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
        $pageFragment = $request->header('X-Public-Page') === '1';
        $fragment = !$pageFragment && $request->header('X-Async-Fragment') === '1';
        return response()->view($fragment ? 'modern.teams.compare.results' : 'modern.teams.compare.index',compact('first','second','comparison','error'))
            ->header('Cache-Control','private, no-store')->header('Vary','X-Async-Fragment, X-Public-Page')->header('X-Public-Page',$pageFragment ? '1' : '0')->header('X-Async-Fragment',$fragment ? '1' : '0');
    }

    public function search(Request $request): JsonResponse
    {
        abort_unless(config('teams.public_enabled'),404);
        $validated = $request->validate(['q'=>['nullable','string','max:100'],'game'=>['nullable','string','regex:/\\A[1-9][0-9]{0,18}\\z/D']]);
        $term = trim($validated['q'] ?? '');
        $game = $validated['game'] ?? '';
        $items = [];
        if (mb_strlen($term) >= 2) {
            $pattern = '%'.addcslashes($term, '\\\\%_').'%';
            $items = Team::query()->publiclyVisible()->with('game:id,name,faName')
                ->when($game !== '', fn ($query) => $query->where('game_id', $game))
                ->where(fn ($query) => $query->where('name', 'like', $pattern)->orWhere('username', 'like', $pattern))
                ->orderBy('name')->orderBy('id')->limit(12)
                ->get(['id','public_id','game_id','name','username','avatar_path'])
                ->map(fn (Team $team) => ['value'=>$team->public_id,'label'=>$team->name,'game'=>$team->game?->faName ?: $team->game?->name,'gameId'=>(string) $team->game_id,'avatar'=>$team->avatar_path ? $team->avatar() : null])->all();
        }
        return response()->json(['items'=>$items])->header('Cache-Control','private, no-store');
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
