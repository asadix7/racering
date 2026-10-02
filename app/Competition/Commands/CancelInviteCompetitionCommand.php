<?php

namespace App\Competition\Commands;

use App\Competition\Commands\Traits\CompetitionCommandsTrait;
use App\Competition\Interfaces\Command;
use App\Models\Competition\Competition;
use Illuminate\Http\Request;

class CancelInviteCompetitionCommand implements Command
{
    /**
     * @var mixed
     */

    use CompetitionCommandsTrait;

    protected $user;
    protected $request;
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
        $this->user = Auth()->user();


        $invite = $competition->invites()->firstWhere(['id' => $this->request->get('id'), 'status' => 1]);
        if (!is_null($invite)) {
            $invite->status = 0;
            $invite->save();
            return [
                'ok'  => true,
                'msg' => 'دعوتنامه با موفقیت لغو شد',
            ];
        }
        return [
            'ok'  => false,
            'msg' => 'دعوتنامه ای یافت نشد',
        ];
    }
}
