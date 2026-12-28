<?php

namespace App\Models;

use App\Competition\CompetitionStrategyFactory;
use App\Enums\ParticipantStatus;
use App\Models\Competition\Competition;
use App\Models\Competition\Elimination\Matches;
use App\Models\Competition\Grouping\CompetitionGroup;
use App\Models\Competition\Grouping\GroupMatch;
use App\Models\Competition\Leauge\LeagueMatch;
use App\Models\Concerns\UsesUuid;
use App\Models\Traits\MatchModelTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\DB;
use Korridor\LaravelHasManyMerged\HasManyMergedRelation;

/**
 * @property User $user
 * @property-read Team|null $team
 */
class Participant extends Model
{
    use UsesUuid;
    use HasManyMergedRelation;

    public $table      = 'participants';
    public $timestamps = true;

    protected $fillable = [
        'id',
        'competition_id',
        'participant_type',
        'participant_id',
        'status',
        'placement',
        'quota',
        'created_at',
        'updated_at',
    ];
    protected $guarded = [];


    /*  protected $casts = [
          'status' => CompetitionStatus::class,
      ];*/

    public function status()
    {
        return @[
            'محروم شده',
            'در انتظار ...',
            'در حال بازی ...',
            'بازی ندارد',
            'انصراف  از بازی',
        ][$this->status];
    }
    public function competition()
    {
        return $this->hasOne(Competition::class, 'id', 'competition_id');
    }

    public function medals()
    {
        return $this->hasMany(Medal::class, 'participant_id', 'id');
    }

    /** @return MorphTo<Model, $this> */
    public function participant(): MorphTo
    {
        return $this->morphTo('participant');
    }
    public function displayName($showVipIcon=false)
    {
        $name = optional($this->participant)->displayName($showVipIcon) ?? 'نام پیش‌فرض';

        return $this->quota == 1 ? $name : "{$name} «{$this->quota}»";
    }

    public function displayNameWithlink()
    {
        return $this->isTeam() ? ($this->team?->displayNameWithlink() ?? '') : (optional($this->user)->displayNameWithlink() ?? '');
    }

    public function getPlayerProfileLink()
    {
        return $this->isTeam() ? ($this->team?->url() ?? '') : (optional($this->user)->url() ?? '');
    }




    public function isTeam(): bool
    {
        return $this->participant_type === morphName(Team::class);
    }

    /** @return BelongsTo<Team, $this> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'participant_id', 'id');
    }

    public function getTeamAttribute(): ?Team
    {
        return $this->isTeam() ? $this->getRelationValue('team') : null;
    }

    public function isRegistered()
    {
        return $this->participant_type === morphName(User::class);
    }


    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'participant_id', 'id');
    }


    /** @return BelongsTo<Unregistered, $this> */
    public function unregistered(): BelongsTo
    {
        return $this->belongsTo(Unregistered::class, 'participant_id', 'id');
    }

    // participant_id is shared by every participant type: without these guards a non-user
    // participant would resolve to the user that happens to have the same id.
    public function getUserAttribute()
    {
        return $this->participant_type === morphName(User::class) ? $this->getRelationValue('user') : null;
    }

    public function getUnregisteredAttribute()
    {
        return $this->participant_type === morphName(Unregistered::class) ? $this->getRelationValue('unregistered') : null;
    }


    /*   public function isRestricted(){
           return $this->status == 0;
       }*/
    public function meta()
    {
        return $this->morphMany(Meta::class, 'metable');
    }
    public function placement()
    {
        return number2string($this->placement);
    }
    public function prize()
    {
        $prizes = Meta::firstWhere([
            'metable_type' => morphName(Competition::class),
            'metable_id'   => $this->competition_id,
            'key'          => 'Prizes',
        ]);
        if (!is_null($prizes)) {
            $prizes = collect(json_decode($prizes->value, true) ?: [])
                ->filter(fn ($prize) => (int) data_get($prize, 'amount', 0) > 0)
                ->values()
                ->all();

            $prize = @$prizes[$this->placement - 1];
            if (is_null($prize)) {
                return 0;
            } else {
                return (int)@$prize['amount'];
            }
        }
        return 0;
    }
    public function getStatusAttribute()
    {
        $status = $this->attributes['status'];

        if ($this->isPlaying()) {
            $status = ParticipantStatus::IN_PROGRESS;
            ;
        } elseif (!$this->hasRemainingMatches() && $status != ParticipantStatus::CANCELED) {
            $status = ParticipantStatus::FINISHED;
        }
        if ($status != $this->attributes['status']) {
            $this->status = $status;
            $this->save();
        }
        return $status;
    }
    public function isPlaying()
    {
        return $this->matches()
            ->whereNull('end_at')
            ->whereNotNull('start_at')
            ->where('start_at', '>', DB::raw('NOW()'))
            ->exists();
    }
    public function hasRemainingMatches()
    {
        return $this->matches()
            ->whereNull('end_at')
            ->exists();
    }

    public function hosted()
    {
        return $this->hasMany(Matches::class, 'host_id');
    }
    public function guested()
    {
        return $this->hasMany(Matches::class, 'guest_id');
    }
    public function matches()
    {
        switch ($this->competition?->WhatTypeOfMatchingIs()) {
            case CompetitionStrategyFactory::GroupingMatches:
                $matchesRelation = GroupMatch::class;
                break;
            case CompetitionStrategyFactory::LeagueMatches:
                $matchesRelation = LeagueMatch::class;
                break;
            default:
                $matchesRelation = Matches::class;
        }

        return $this->hasManyMerged($matchesRelation, ['host_id', 'guest_id']);
    }

    public function Newscore($getSum = false)
    {
        $matches = $this->matches()->get();
        $results = ['win' => 0, 'lose' => 0, 'draw' => 0];

        if ($matches->isNotEmpty()) {
            $results = $matches->reduce(function ($carry, $match) {
                /** @var MatchModelTrait $match */
                if ($match->winner() == 'tie') {
                    $carry['draw']++;
                } elseif ( $match->winner()?->id == $this?->id && $match->IsCountableWinne()) {
                    $carry['win']++;
                } else {
                    $carry['lose']++;
                }
                return $carry;
            }, $results);
        }

        return $results;
    }

    public function getUserAchievementScore($getSum = false)
    {
         $gameRankingScore = $this->competition->game()->rankingData;

        /*
            $scores = [];
            foreach ($this->Newscore() as $key => $value) {
                $scores[$key] = $value * $gameRankingScore[$key];
            }
            return array_sum($scores)
         ;*/
    }

    public function score()
    {

        $rankingMultipliers =  $this->competition->game()->rankingData ;
        $participantScores =   $this->Newscore();

        $scores=[];
        foreach ($participantScores as $key => $value) {
            $multiplier = ($rankingMultipliers[$key] ?? 0) ;
            $scores[$key] =(int) round($value * $multiplier);
        }


        return (int) array_sum($scores);


        /*  $matches = $this->matches()->get();
          if (!is_null($matches)){
              return $matches->reduce(function($carry, $match){
                  if ($match->host_id == $this->id){
                      return $carry + (int)$match->host_score;
                  }else{
                      return $carry + (int)$match->guest_score;
                  }
              }, 0);
          }else {
              return 0;
          }*/
    }




    public function rank()
    {
        return $this->matches()->count();
    }
    public function countWins()
    {
        $countOfWins = $this->matches()->where('winner', '=', $this->id)->count();
        if (
            $this->competition->type == CompetitionStrategyFactory::GROUP_TYPE_NUMBER && $this->competition->step == CompetitionStrategyFactory::FinishGroupingMatchesStep
        ) {
            $countOfGroupingWins = $this->countGroupingWins();
            $countOfWins += $countOfGroupingWins;
        }

        return $countOfWins;
    }

    public function countGroupingWins()
    {
        return $this->hasManyMerged(GroupMatch::class, ['host_id', 'guest_id'])
                    ->where('winner', '=', $this->id)->count();
    }
    public function countLoses()
    {
        $count = $this->matches()->whereNotIn('winner', [$this->id, 'tie'])->count();
        if (
            $this->competition->type == CompetitionStrategyFactory::GROUP_TYPE_NUMBER && $this->competition->step == CompetitionStrategyFactory::FinishGroupingMatchesStep
        ) {
            $countOfGroupingWins = $this->countGroupingLoses();
            $count += $countOfGroupingWins;
        }
        return $count;
    }

    public function countGroupingLoses()
    {
        return $this->hasManyMerged(GroupMatch::class, ['host_id', 'guest_id'])
                    ->whereNotIn('winner', [$this->id, 'tie'])->count();
    }


    public function countDraws()
    {
        $count = $this->matches()->where('winner', '=', 'tie')->count();
        if (
            $this->competition->type == CompetitionStrategyFactory::GROUP_TYPE_NUMBER && $this->competition->step == CompetitionStrategyFactory::FinishGroupingMatchesStep
        ) {
            $countOfGroupingWins = $this->countGroupingDraws();
            $count += $countOfGroupingWins;
        }
        return $count;
    }
    public function countGroupingDraws()
    {
        return $this->hasManyMerged(GroupMatch::class, ['host_id', 'guest_id'])
                    ->where('winner', '=', 'tie')->count();
    }
    public function can_cansel()
    {
        return $this->status != ParticipantStatus::CANCELED;
    }


    public function MatchTimeConversations()
    {
        return $this->hasMany(MatchTimeConversation::class);
    }

    public function getHostGameIds()
    {
        return optional($this->participant)->profileGames()->get() ?? [];
    }

    public function getPlayerGameIdForGame($gameID)
    {
        return optional($this->user)->getPlayerProfileOfGames($gameID) ?? 'نام پیش‌فرض';
    }

    public function competition_groups()
    {
        return $this->belongsToMany(CompetitionGroup::class, "participant_group", "participant_id", "group_id")
            ->withPivot('allow_to_go_next_step', 'rank');
    }


    public function isBan()
    {
        $competitionInfo = $this->competition()->first();

        $user = $this->participant;
        if (!$user instanceof User || !$competitionInfo) {
            return false;
        }
        return $user->isBanForThisCompetition()->where([
                        "competition_id" => $competitionInfo->id,
                        "creator_id"     => $competitionInfo->user_id,
                    ])->exists();
    }
    public function getStatusNameAttribute(): string
    {
        return ParticipantStatus::getStatusName($this->status);
    }




}
