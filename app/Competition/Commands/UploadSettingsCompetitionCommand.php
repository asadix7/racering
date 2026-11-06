<?php

namespace App\Competition\Commands;

use App\Competition\Commands\Traits\CompetitionCrudTrait;
use App\Competition\Interfaces\Command;
use App\Competition\Traits\CancellationAssets;
use App\Competition\Validator;
use App\Models\Competition\Competition;
use App\Models\Enums\CompetitionApprovalStatus;
use App\Models\FrozenAssets;
use App\Services\Competition\CompetitionApprovalService;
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
    private CompetitionApprovalService $approvalService;


    public function __construct(
        Request $request,
        CompetitionService $competitionService,
        Validator $validator,
        CompetitionApprovalService $approvalService
    )
    {
        $this->request = $request;
        $this->competitionService = $competitionService;
        $this->validator = $validator;
        $this->approvalService = $approvalService;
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

            // ویرایش مسابقه منتشر شده توسط سازنده تا تایید مدیریت اعمال نمی‌شود
            if ($this->approvalService->mustHoldChanges($competition, $this->user))
            {
                $this->approvalService->holdSettings($competition, $this->user, $this->request->all());

                return Redirect::route('dashboard.competitions.edit', $competition->id . "#settings")
                    ->with('message', 'تغییرات ثبت شد و پس از تایید مدیریت سایت اعمال می‌شود');
            }

            $this->competitionService->editCompetition($this->request, $competition, $this->user);
            if ($competition->wasChanged('start_at') and $competition->isHaveParticipant())
            {
                CompetitionApprovalService::applyStartAtPenalty($competition, isAdmin());
            }

            // مسابقه رد شده پس از اصلاح دوباره برای بررسی ارسال می‌شود
            if ($competition->isRejected() && !isAdmin())
            {
                $competition->forceFill(['approval_status' => CompetitionApprovalStatus::PENDING])->save();

                return Redirect::route('dashboard.competitions.edit', $competition->id . "#settings")
                    ->with('message', 'تغییرات ذخیره شد و مسابقه دوباره برای بررسی مدیریت ارسال شد');
            }
        } catch (\Exception $exception)
        {
            $previousUrl = URL::previous();
            $url = $previousUrl . '#settings';

            return Redirect::to($url)->withErrors([$exception->getMessage()]);
        }


        return Redirect::route('dashboard.competitions.edit', $competition->id . "#settings")->with('message', 'تنظیمات با موفقیت ذخیره شد');
    }

}
