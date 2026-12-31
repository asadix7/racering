<?php

namespace App\Services\Competition;

use App\Enums\CompetitionStatus;
use App\Enums\MatchStatus;
use App\Enums\ParticipantStatus;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Morilog\Jalali\Jalalian;

final class TeamCompetitionCalendar
{
    public function read(User $actor, ?Team $selectedTeam, mixed $mode, mixed $date): array
    {
        Gate::forUser($actor)->authorize('accessDashboard', Team::class);
        abort_unless(in_array($mode, ['week','month'], true), 404);
        abort_unless(is_string($date) && preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $date, $parts)
            && checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])
            && (int)$parts[1] >= 1900 && (int)$parts[1] <= 2100, 404);
        $anchor = Carbon::createFromFormat('!Y-m-d', $date, config('app.timezone'));
        if ($mode === 'week') {
            $start = $anchor->copy()->startOfWeek(Carbon::SATURDAY);
            $end = $start->copy()->addWeek();
        } else {
            $jalali = Jalalian::fromCarbon($anchor);
            $start = (new Jalalian($jalali->getYear(), $jalali->getMonth(), 1))->toCarbon()->startOfDay();
            $end = $start->copy()->addDays((new Jalalian($jalali->getYear(), $jalali->getMonth(), 1))->getMonthDays());
        }
        $teams = Team::query()->where(fn ($q) => $q->where('owner_id',$actor->id)
            ->orWhereHas('members',fn ($m) => $m->where('users.id',$actor->id)));
        if ($selectedTeam) {
            Gate::forUser($actor)->authorize('viewDashboard',$selectedTeam);
            $teams->whereKey($selectedTeam->id);
        }
        $base = app(TeamCompetitionOperationsView::class)->competitions($actor)->visible()
            ->whereIn('status',[CompetitionStatus::SIGNING_UP,CompetitionStatus::BREAK_TIME,CompetitionStatus::IN_PROGRESS,CompetitionStatus::FINISHED]);
        $participants = DB::table('participants')->where('participant_type',(new Team())->getMorphClass())
            ->whereIn('participant_id',$teams->select('teams.id'))
            ->whereIn('competition_id',(clone $base)->select('competitions.id'))
            ->whereIn('status',[ParticipantStatus::AWAITING,ParticipantStatus::IN_PROGRESS,ParticipantStatus::FINISHED]);
        $competitionIds = (clone $participants)->select('competition_id');
        $events = collect();
        $limit = 200;
        foreach ((clone $base)->whereIn('competitions.id',$competitionIds)->where('start_at','>=',$start)
            ->where('start_at','<',$end)->orderBy('start_at')->orderBy('id')->limit($limit+1)->get(['id','title','start_at']) as $row) {
            $events->push(['kind'=>'competition','id'=>$row->id,'competition_id'=>$row->id,'title'=>$row->title,'start_at'=>(string)$row->start_at]);
        }
        foreach ([
            'elimination'=>new \App\Models\Competition\Elimination\Matches(),
            'group'=>new \App\Models\Competition\Grouping\GroupMatch(),
            'league'=>new \App\Models\Competition\Leauge\LeagueMatch(),
        ] as $kind=>$model) {
            $ids = (clone $participants)->select('participants.id');
            $rows = DB::table($model->getTable().' as m')->join('competitions as c','c.id','=','m.competition_id')
                ->whereIn('m.competition_id',(clone $base)->select('competitions.id'))
                ->where(fn ($q)=>$q->whereIn('m.host_id',clone $ids)->orWhereIn('m.guest_id',clone $ids))
                ->whereNotNull('m.host_id')->whereNotNull('m.guest_id')
                ->where('m.start_at','>=',$start)->where('m.start_at','<',$end)
                ->whereIn('m.status',[MatchStatus::SCHEDULE_PENDING->value,MatchStatus::STARTING->value,MatchStatus::WAITING_TO_START->value,MatchStatus::FINISHED->value])
                ->orderBy('m.start_at')->orderBy('m.id')->limit($limit+1)
                ->get(['m.id','m.competition_id','m.start_at','c.title']);
            foreach ($rows as $row) {
                $events->push(['kind'=>$kind,'id'=>$row->id,'competition_id'=>$row->competition_id,'title'=>$row->title,'start_at'=>(string)$row->start_at]);
            }
        }
        $truncated = $events->count() > $limit;
        $events = $events->sortBy([['start_at','asc'],['kind','asc'],['id','asc']])->take($limit)->groupBy(fn ($event)=>Carbon::parse($event['start_at'])->toDateString());
        $days = [];
        for ($day=$start->copy(); $day->lt($end); $day->addDay()) {
            $days[] = ['date'=>$day->toDateString(),'label'=>Jalalian::fromCarbon($day)->format('j'),'weekday'=>$day->dayOfWeek,
                'today'=>$day->isToday(),'events'=>$events->get($day->toDateString(),collect())];
        }
        return ['mode'=>$mode,'date'=>$date,'days'=>$days,'offset'=>($start->dayOfWeek+1)%7,
            'label'=>Jalalian::fromCarbon($start)->format('Y/m/d').' — '.Jalalian::fromCarbon($end->copy()->subDay())->format('Y/m/d'),
            'previous'=>$start->copy()->subDay()->toDateString(),'next'=>$end->toDateString(),'truncated'=>$truncated];
    }
}
