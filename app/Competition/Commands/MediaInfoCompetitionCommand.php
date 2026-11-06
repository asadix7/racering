<?php

namespace App\Competition\Commands;

use App\Competition\Commands\Traits\CompetitionCommandsTrait;
use App\Competition\Interfaces\Command;
use App\Models\Competition\Competition;
use App\Rules\Media\GalleryFile;
use App\Services\Competition\CompetitionApprovalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MediaInfoCompetitionCommand implements Command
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
                'id'          => ['required', 'string', new GalleryFile($competition)],
                'alt'         => ['nullable', 'string', 'max:255'],
                'asThumbnail' => ['nullable', 'boolean'],
                'asBanner'    => ['nullable', 'boolean'],
            ]);
            $results = [
                'ok' => true, // Default value
            ];
            if ($validator->fails()) {
                $results = [
                    'ok'  => false,
                    'msg' => $validator->errors()->first(),
                ];
            } else {
                // Alt Attribute
                $gallery                     = $competition->meta()->with('media')
                    ->whereIn('key', ['gallery', CompetitionApprovalService::PENDING_GALLERY_KEY])
                    ->firstWhere(['value' => $this->request->get('id')]);
                $gallery->media->description = $this->request->get('alt');
                $gallery->media->save();

                $approvalService = app(CompetitionApprovalService::class);
                if ($approvalService->mustHoldChanges($competition, $this->user)) {
                    // انتخاب تصویر شاخص / بنر تا تایید مدیریت اعمال نمی‌شود
                    $this->holdSelection($approvalService, $competition, $gallery->media->id);

                    return [
                        'ok'     => true,
                        'msg'    => 'تغییرات تصویر پس از تایید مدیریت سایت اعمال می‌شود',
                        'result' => [
                            'id'          => $gallery->media->id,
                            'description' => $gallery->media->description,
                            'asThumbnail' => (bool) $this->request->get('asThumbnail'),
                            'asBanner'    => (bool) $this->request->get('asBanner'),
                        ],
                    ];
                }

                //Choosing Thumbnail
                if ((bool) $this->request->get('asThumbnail')) {
                    $asThumbnail        = $competition->meta()->firstOrNew(['key' => 'thumbnail']);
                    $asThumbnail->value = $gallery->media->id;
                    $asThumbnail->save();
                } else {
                    $competition->meta()->firstOrNew(['key' => 'thumbnail', 'value' => $gallery->media->id])->delete();
                }

                //Choosing Banner
                if ((bool) $this->request->get('asBanner')) {
                    $asBanner        = $competition->meta()->firstOrNew(['key' => 'banner']);
                    $asBanner->value = $gallery->media->id;
                    $asBanner->save();
                } else {
                    $competition->meta()->firstOrNew(['key' => 'banner', 'value' => $gallery->media->id])->delete();
                }

                $results['result'] = [
                    'id'          => $gallery->media->id,
                    'description' => $gallery->media->description,
                    'asThumbnail' => (bool) $this->request->get('asThumbnail'),
                    'asBanner'    => (bool) $this->request->get('asBanner'),
                ];
                $results['msg'] = 'اطلاعات رسانه با موفقیت ذخیره شد';
            }
        } else {
            $results = [
                'ok'  => false,
                'msg' => 'در حال حاضر این امکان وجود ندارد',
            ];
        }
        return $results;
    }

    private function holdSelection(CompetitionApprovalService $approvalService, Competition $competition, $mediaId): void
    {
        $revision = $competition->pendingRevision()->first();
        foreach (['thumbnail' => 'asThumbnail', 'banner' => 'asBanner'] as $key => $field) {
            if ((bool) $this->request->get($field)) {
                $approvalService->holdMediaSelection($competition, $this->user, $key, $mediaId);
                continue;
            }
            // unchecking: only matters if this media is (or is about to be) the thumbnail / banner
            $live = optional($competition->meta()->firstWhere(['key' => $key]))->value;
            $held = data_get($revision, "media.{$key}");
            if ((string) $live === (string) $mediaId || (string) $held === (string) $mediaId) {
                $approvalService->holdMediaSelection($competition, $this->user, $key, null);
            }
        }
    }
}
