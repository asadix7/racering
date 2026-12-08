<?php

namespace App\Competition\Commands;

use App\Competition\Commands\Traits\CompetitionCommandsTrait;
use App\Competition\Interfaces\Command;
use App\Enums\CompetitionLogStatus;
use App\Models\Competition\Competition;
use App\Models\CompetitionBan;
use App\Models\Participant;
use App\Notifications\Channels\LogChannel;
use App\Notifications\Restricted;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class RestrictCompetitionCommand implements Command
{
    use CompetitionCommandsTrait;
    /**
     * @var mixed
     */
    private $user;

    /**
     * @param  mixed  $user
     */
    protected $player;
    protected $fromDate;
    protected $request;
    protected $isPeriod;
    protected $reason;


    public function __construct(Request $request)
    {
        $this->player   = $request->player;
        $this->fromDate = $request->restrictTo;
        $this->isPeriod = $request->isPeriod;
        $this->reason   = $request->reason;
        $this->request  = $request;
    }



    /**
     * @param  Request  $request
     * @param  Competition $competition
     * @return array
     */
    public function execute($competition)
    {
        $this->user = Auth()->user();


        /** @var Participant $player */

        $this->validate($competition);
        $player           = $this->getPlayer($this->player, $competition);
        $competitionOwner = $competition->user_id;


        $BanData = CompetitionBan::where([
             "user_id"    => $player->user->id,
             "creator_id" => $competitionOwner,
         ])->get();


        if ($BanData->isNotEmpty()) {
            throw new Exception('این بازیکن قبلا محروم شده است');
        }

        $permanent = 0;
        $date      = null;
        if ($this->isPeriod == 1) {
            if (empty($this->fromDate)) {
                throw new Exception('تاریخ نمیتواند خالی باشد ');
            }
            $date = Carbon::createFromTimestamp($this->fromDate, date_default_timezone_get())->toDateTimeString();
        } else {
            $permanent = 1;
        }


        $competition->bans()->create([
            "user_id"    => $player->user->id,
            "creator_id" => $competitionOwner,
            "end_at"     => $date,
            "permanent"  => $permanent,
            "reason"     => strip_tags($this->reason),
        ]);


        $this->setCompetitionLogChanges($competition, $player);

        $player->user->notify(new Restricted($competition, strip_tags($this->reason), $player));


        return [
            'ok'  => true,
            'msg' => "بازیکن {$player->displayName()}   محروم شد ",
        ];
    }

    private function validate(Competition $competition)
    {
        $validator = Validator::make($this->request->all(), [
            'reason' => ['required', 'string', 'max:255'],
        ]);
        $validator->setAttributeNames([
            'reason' => 'دلیل ',
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }


    protected function setCompetitionLogChanges(Competition $competition, $player)
    {
        $log = new LogChannel();
        $log->invokeStoreLog([
            'competition_id' => $competition->id,
            'type'           => CompetitionLogStatus::Restrict,
            'data'           => "بازیکن {$player->displayNameWithlink()} با موفقیت محروم شد",
        ]);
    }
}
