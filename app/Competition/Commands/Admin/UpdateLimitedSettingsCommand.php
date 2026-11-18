<?php

namespace App\Competition\Commands\Admin;

use App\Competition\Interfaces\Command;
use App\Competition\Validator;
use App\Models\Competition\Competition;
use App\Services\Competition\CompetitionApprovalService;
use App\Services\Competition\LimitedSettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

/** settings form of a competition admin without full access (description / postpone / prizes) */
class UpdateLimitedSettingsCommand implements Command
{
    public function __construct(
        protected Request $request,
        protected Validator $validator,
        protected LimitedSettingsService $limitedSettings,
        protected CompetitionApprovalService $approvalService,
    ) {
    }

    /**
     * @param Competition $competition
     */
    public function execute($competition)
    {
        $user = auth()->user();

        try {
            $this->validator->validateCompetitionActive($competition);
            $data = $this->limitedSettings->filter($competition, $this->request->all());

            if ($this->approvalService->mustHoldChanges($competition, $user)) {
                $this->approvalService->holdLimitedSettings($competition, $user, $data);

                return Redirect::route('dashboard.competitions.edit', $competition->id . '#settings')
                    ->with('message', 'تغییرات ثبت شد و پس از تایید مدیریت سایت اعمال می‌شود');
            }

            $this->limitedSettings->apply($competition, $data);
        } catch (ValidationException $exception) {
            return Redirect::to(URL::previous() . '#settings')->withErrors($exception->errors())->withInput();
        } catch (\Exception $exception) {
            return Redirect::to(URL::previous() . '#settings')->withErrors([$exception->getMessage()]);
        }

        return Redirect::route('dashboard.competitions.edit', $competition->id . '#settings')
            ->with('message', 'تنظیمات با موفقیت ذخیره شد');
    }
}
