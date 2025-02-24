<?php

namespace App\Competition\Commands;

use App\Competition\Commands\Traits\CompetitionMatchesTrait;
use App\Competition\CompetitionStrategyFactory;
use App\Competition\Interfaces\Command;
use App\Events\Match\SetMatchResult;
use App\Models\Competition\Competition;
use App\Models\Traits\MatchModelTrait;
use App\Rules\Winner;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SetResultCompetitionCommand implements Command
{
    use CompetitionMatchesTrait;
    public const TIE = 'tie';
    /**
     * @var mixed
     */

    protected $user;
    protected $request;
    private Competition $competition;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }
    /**
     * @param  Competition $competition
     * @return array
     */
    public function execute($competition)
    {
        $this->user        = Auth()->user();
        $this->competition = $competition;


        /** @var MatchModelTrait $match */
        $match = $this->getMatch($competition, $this->request->get('match_id'));

        if (!$match->canSetResult()) {
            throw new Exception('در حال حاضر این امکان وجود ندارد');
        }


        if ($match->isEnd() && !($competition->canSetMatchesResult())) {
            throw new Exception('نتیجه قبلا ثبت شده است ');
        }

        if (!$match->hasUserParticipation($this->user->id)) {
            throw new Exception('شما مجوز این کار را ندارید ');
        }


        $host_score  = $this->request->get('host_score');
        $guest_score = $this->request->get('guest_score');

        $winner = $this->request->get('winner');


        $isEnd = (bool)$this->request->get('is_end');




        $this->invokeSetResult($competition, $match, $isEnd, $winner, $host_score, $guest_score);

        $results = [
            'ok'     => true,
            'msg'    => 'نتیجه با موفقیت ثبت شد',
            'result' => $match->result(),
        ];
        return $results;
    }



    private function validator(Competition $competition)
    {
        $validator = Validator::make($this->request->all(), [
            'match_id'    => ['required', 'string'],
            'host_score'  => ['nullable', 'integer', 'max:255'],
            'guest_score' => ['nullable', 'integer', 'max:255'],
            'winner'      => ['required', 'string', new Winner($competition)],
        ]);
        $validator->setAttributeNames([
            'match_id' => 'شناسه مسابقه',
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        if (
            !($competition->is_online)
            && $competition->canSetMatchesResult()) {
            throw new Exception("شما مجاز به ثبت نتیجه نیسستید ");
        }
    }



    public function invokeSetResult($competition, $match, $isEnd, $winner, $host_score, $guest_score)
    {
        $this->canHaveTieResult($competition, $winner);

        /** @var MatchModelTrait $match */


        if ($host_score == $guest_score) {
            $match->winner = $winner ?: self::TIE; // اگر winner در request نباشد، مساوی (TIE) تنظیم می‌شود.
        } else {
            if ($host_score > $guest_score && $match->has_host()) {
                $match->winner = $match->host_id;
            } elseif ($guest_score > $host_score && $match->has_guest()) {
                $match->winner = $match->guest_id;
            } else {
                $match->winner = self::TIE;
            }
        }

    /*
        if ($winner == 'host' && $match->has_host()) {
            $match->winner = $match->host_id;
        } elseif ($winner == 'guest' && $match->has_guest()) {
            $match->winner = $match->guest_id;
        } else {
            $match->winner = self::TIE;
        }*/

        $match->status = 3;

        if ($match->has_host()) {
            $match->host_score = $host_score;
        }
        if ($match->has_guest()) {
            $match->guest_score = $guest_score;
        }

        $match->end_at = null;

        if ($isEnd) {
            $match->status = 5;
            $match->end_at = Carbon::now();
        }

        if (is_null($match->start_at)) {
            $match->start_at = Carbon::now();
        }

        $match->save();

        $this->invokeEvent($match);
    }


    private function canHaveTieResult(Competition $competition, $winner)
    {
        if (
            $competition->WhatTypeOfMatchingIs() == CompetitionStrategyFactory::EliminationMatches
            && 
            $this->isTieResult($winner)
        
        ) {
            throw new Exception("شما در این مرحله مجاز به ثبت نتیجه  مساوی نیستید ");
        }
    }

    private function invokeEvent($match)
    {
        SetMatchResult::dispatch($match->competition()->first(), $match);
    }

    private function isTieResult()
    {
        return   $this->request->host_score ==  $this->request->guest_score;

    }
}
