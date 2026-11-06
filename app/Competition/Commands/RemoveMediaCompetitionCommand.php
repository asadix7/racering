<?php

namespace App\Competition\Commands;

use App\Competition\Commands\Traits\CompetitionCommandsTrait;
use App\Competition\Interfaces\Command;
use App\Models\Competition\Competition;
use App\Rules\Media\GalleryFile;
use App\Services\Competition\CompetitionApprovalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class RemoveMediaCompetitionCommand implements Command
{
    use CompetitionCommandsTrait;
    /**
     * @var mixed
     */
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

        if ($competition->canUpload()) {
            $validator = Validator::make($this->request->all(), [
                'id' => ['required', 'string', new GalleryFile($competition)],
            ]);
            $results = ['ok' => true];
            if ($validator->fails()) {
                $results['ok']  = false;
                $results['msg'] = $validator->errors()->first();
            } else {
                $disk    = config('app.media.competitions.disk');
                $gallery = $competition->meta()->with('media')
                    ->whereIn('key', ['gallery', CompetitionApprovalService::PENDING_GALLERY_KEY])
                    ->firstWhere(['value' => $this->request->get('id')]);

                $approvalService = app(CompetitionApprovalService::class);
                if ($gallery->key === 'gallery' && $approvalService->mustHoldChanges($competition, $this->user)) {
                    // حذف تصویر منتشر شده تا تایید مدیریت اعمال نمی‌شود
                    $approvalService->holdMediaRemoval($competition, $this->user, $gallery->value);
                    $results['pending'] = true;
                    $results['msg']     = 'حذف تصویر پس از تایید مدیریت سایت اعمال می‌شود';
                } else {
                    $gallery->media->remove($disk);
                }
            }
        } else {
            $results = [
                'ok'  => false,
                'msg' => 'در حال حاضر این امکان وجود ندارد',
            ];
        }
        return $results;
    }
}
