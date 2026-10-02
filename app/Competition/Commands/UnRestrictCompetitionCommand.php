<?php

namespace App\Competition\Commands;

use App\Competition\Commands\Traits\CompetitionCommandsTrait;
use App\Competition\Interfaces\Command;
use App\Models\Competition\Competition;
use App\Notifications\UnRestricted;
use Illuminate\Http\Request;

class UnRestrictCompetitionCommand implements Command
{
    use CompetitionCommandsTrait;
    /**
     * @var mixed
     */

    protected $user;
    protected $request;
    protected $player;

    public function __construct(Request $request)
    {
        $this->request = $request;
        $this->player  = $request->player;
    }

    /**
     * @param  Competition $competition
     * @return array
     */
    public function execute($competition)
    {
        $this->user = Auth()->user();

        $competitionOwner = $competition->user_id;
        $player           = $this->getPlayer($this->player, $competition);


        $competition->bans()
            ->where('user_id', $player->user->id)
            ->where('creator_id', $competitionOwner)
            ->delete();


        $player->user->notify(new UnRestricted($competition, $player));


        return [
            'ok'  => true,
            'msg' => "بازیکن {$player->displayName()} با موفقیت از محرومیت خارج شد",
        ];
    }
}
