<?php

namespace App\Services\Team;

use App\Models\Team;
use App\Models\Like;
use App\Enums\CompetitionStatus;
use App\Enums\ParticipantStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class PublicTeamDirectoryFilters
{
    public function parse(Request $request): array
    {
        $games = $request->query('games', []);
        abort_unless(is_array($games) && array_is_list($games) && count($games) <= 30, 404);
        foreach ($games as $id) {
            abort_unless(is_string($id) && preg_match('/^[1-9][0-9]{0,18}$/D', $id), 404);
        }
        $filters = ['games' => array_values(array_unique($games))];
        foreach ([
            'fee' => ['free', 'paid'],
            'admission' => ['open', 'approval', 'invite'],
            'capacity' => ['available', 'full'],
            'competition' => ['active', 'none'],
            'sort' => ['name', 'popularity', 'members', 'honors'],
        ] as $key => $allowed) {
            $value = $request->query($key) ?? '';
            abort_unless(is_string($value) && ($value === '' || in_array($value, $allowed, true)), 404);
            $filters[$key] = $value;
        }
        return $filters;
    }

    /** @param Builder<Team> $query */
    public function apply(Builder $query, array $filters, iterable $games): void
    {
        if ($filters['games'] !== []) {
            $query->whereIn('teams.game_id', $filters['games']);
        }
        if ($filters['admission'] !== '') {
            $query->where('teams.membership_mode', $filters['admission']);
        }
        if ($filters['capacity'] !== '') {
            $limits = app(TeamSettings::class)->publicMemberLimits($games);
            $groups = [];
            foreach ($limits as $game => $limit) {
                $groups[$limit][] = $game;
            }
            $query->where(function ($outer) use ($groups, $filters) {
                $outer->whereRaw('1 = 0');
                foreach ($groups as $limit => $ids) {
                    $outer->orWhere(function ($group) use ($limit, $ids, $filters) {
                        $group->whereIn('teams.game_id', $ids)->where(
                            DB::table('team_memberships')->whereColumn('team_id', 'teams.id')->selectRaw('COUNT(*)'),
                            $filters['capacity'] === 'available' ? '<' : '>=',
                            $limit
                        );
                    });
                }
            });
        }
        if ($filters['fee'] !== '') {
            $driver = DB::connection()->getDriverName();
            $scope = $driver === 'sqlite' ? "'teams.membership.tariff.' || teams.id" : "CONCAT('teams.membership.tariff.', teams.id)";
            $amount = DB::table('team_setting_revisions')->whereRaw("scope = ".$scope)
                ->orderByDesc('id')->limit(1)->selectRaw("JSON_EXTRACT(new_values, '$.annual_fee')");
            $query->whereRaw('COALESCE(CAST(('.$amount->toSql().') AS DECIMAL(20,0)), 0) '.($filters['fee'] === 'free' ? '=' : '>').' 0', $amount->getBindings());
        }
        if ($filters['competition'] !== '') {
            $registrations = DB::table('participants as p')->join('competitions as c', 'c.id', '=', 'p.competition_id')
                ->whereColumn('p.participant_id', 'teams.id')->whereColumn('c.game_id', 'teams.game_id')
                ->where('p.participant_type', (new Team())->getMorphClass())
                ->whereIn('p.status', [ParticipantStatus::AWAITING, ParticipantStatus::IN_PROGRESS])
                ->where('c.is_team', 1)->where('c.is_fake', 0)->where('c.is_public', 1)
                ->where('c.publish', 1)->where('c.approval_status', 1)
                ->whereIn('c.status', [CompetitionStatus::SIGNING_UP, CompetitionStatus::BREAK_TIME, CompetitionStatus::IN_PROGRESS]);
            $query->whereExists($registrations, 'and', $filters['competition'] === 'none');
        }
        $metric = match ($filters['sort']) {
            'popularity' => Like::query()->where('likeable_type', (new Team())->getMorphClass())
                ->where('action', Like::FOLLOW)->whereColumn('likeable_id', 'teams.id')->selectRaw('COUNT(DISTINCT user_id)'),
            'members' => DB::table('team_memberships as m')->join('users as u', 'u.id', '=', 'm.user_id')
                ->whereColumn('m.team_id', 'teams.id')->whereNull('u.deleted_at')->where('u.inactive', 0)->selectRaw('COUNT(*)'),
            'honors' => DB::table('team_sporting_honors as h')->join('competitions as c', 'c.id', '=', 'h.competition_id')
                ->whereColumn('h.team_id', 'teams.id')->whereColumn('h.subject_id', 'h.team_id')
                ->whereColumn('c.game_id', 'teams.game_id')->where('h.subject_kind', 'team')
                ->where('c.is_team', 1)->where('c.is_fake', 0)->where('c.is_public', 1)
                ->where('c.publish', 1)->where('c.approval_status', 1)->where('c.status', CompetitionStatus::FINISHED)
                ->whereIn('h.medal', ['gold', 'silver', 'bronze'])->selectRaw('COUNT(*)'),
            default => null,
        };
        if ($metric !== null) {
            $query->orderByDesc($metric);
        }
    }
}
