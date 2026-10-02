<?php

namespace App\Competition\Commands;

use App\Competition\Commands\Traits\CompetitionCrudTrait;
use App\Competition\Interfaces\Command;
use App\Competition\Traits\CancellationAssets;
use App\Competition\Validator;
use App\Models\Competition\Competition;
use App\Models\FrozenAssets;
use App\Services\CompetitionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\URL;

class UploadSettingsCompetitionCommand implements Command {

    use CompetitionCrudTrait;

private CompetitionService $competitionService;

    protected $user;
    protected $request;
private Validator $validator;


    public function __construct(
        Request $request,
        CompetitionService $competitionService,
        Validator $validator
    )
    {
        $this->request = $request;
        $this->competitionService = $competitionService;
        $this->validator = $validator;
    }


    /**
     * @param  Competition $competition
     * @return array
     */
    public function execute($competition)
    {
        $this->user = Auth()->user();

        try
        {
            $this->validator->validateUpdateRequest($competition);

            $this->competitionService->editCompetition($this->request, $competition, $this->user);
            if ($competition->wasChanged('start_at') and $competition->isHaveParticipant())
            {
                if ($competition->start_at_update_count < 3 and !isAdmin())
                {
                    $competition->start_at_update_count += 1;
                    $competition->save();
                    $penaltyPercent = Competition::PENALTY[$competition->start_at_update_count];
                    $this->calcDelayFee($competition, $penaltyPercent);
                }
                elseif (isAdmin()){
                    $penaltyPercent = Competition::PENALTY[3];
                    $this->calcDelayFee($competition, $penaltyPercent);
                }
            }
        } catch (\Exception $exception)
        {
            $previousUrl = URL::previous();
            $url = $previousUrl . '#settings';

            return Redirect::to($url)->withErrors([$exception->getMessage()]);
        }


        return Redirect::route('dashboard.competitions.edit', $competition->id . "#settings")->with('message', 'تنظیمات با موفقیت ذخیره شد');
    }

    private function calcDelayFee($competition, $penaltyPercent)
    {
        $frozenAsset = $competition->creator()->frozenAssetsForCancellation($competition->id);
        if($frozenAsset){
            $penalty = ($frozenAsset->amount * $penaltyPercent) / 100;
            $frozenAsset->amount = $frozenAsset->amount - $penalty;
            $frozenAsset->save();
        }
    }

}
