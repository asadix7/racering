<?php

namespace App\Services\Team;

use Illuminate\Http\Request;
use App\Models\Team;

final class DashboardTeamFilters
{
    public function parse(Request $request): array
    {
        $game = $request->query('game') ?? '';
        $role = $request->query('role') ?? '';
        $memberSearch = $request->query('member_q') ?? '';
        $memberRole = $request->query('member_role') ?? '';
        $memberSort = $request->query('member_sort', 'oldest');
        abort_unless(is_string($game) && ($game === '' || preg_match('/^[1-9][0-9]{0,18}$/D', $game)), 404);
        abort_unless(in_array($role, ['', 'owner', 'captain', 'member'], true), 404);
        abort_unless(is_string($memberSearch) && mb_strlen($memberSearch) <= 100, 404);
        abort_unless(in_array($memberRole, ['', 'owner', 'captain', 'member'], true), 404);
        abort_unless(in_array($memberSort, ['oldest', 'newest', 'name'], true), 404);

        return ['game'=>$game, 'role'=>$role, 'member_q'=>trim($memberSearch), 'member_role'=>$memberRole, 'member_sort'=>$memberSort];
    }

    public function roster($query, array $filters, Team $team, string $pivot = 'team_memberships')
    {
        if ($filters['member_q'] !== '') {
            $query->where('users.username', 'like', '%'.addcslashes($filters['member_q'], '\\%_').'%');
        }
        if ($filters['member_role'] === 'owner') {
            $query->where('users.id', $team->owner_id);
        } elseif ($filters['member_role'] === 'captain') {
            $query->where('users.id', '!=', $team->owner_id);
            $query->whereBetween($pivot.'.captain_priority', [1, 3]);
        } elseif ($filters['member_role'] === 'member') {
            $query->where('users.id', '!=', $team->owner_id)->whereNull($pivot.'.captain_priority');
        }
        if ($filters['member_sort'] === 'name') {
            $query->orderBy('users.username');
        }
        return $query->orderBy($pivot.'.id', $filters['member_sort'] === 'newest' ? 'desc' : 'asc');
    }
}
