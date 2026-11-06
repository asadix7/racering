<?php

namespace App\Competition\Commands;

use App\Competition\Commands\Traits\CompetitionCommandsTrait;
use App\Competition\Interfaces\Command;
use App\Models\Competition\Competition;
use App\Rules\Media\GalleryLimit;
use App\Services\Competition\CompetitionApprovalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class UploadMediaCompetitionCommand implements Command
{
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

        if ($competition->canUpload()) {
            $mediaOptions = config('app.media.competitions');
            $validator    = Validator::make($this->request->all(), [
                'file'   => ['required', 'array', "size:1", new GalleryLimit('competitions', $competition)],
                'file.0' => ['required', 'file', 'max:' . @$mediaOptions['maxFileSize'], 'mimes:' . implode(',', @$mediaOptions['validMimes'])],
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'ok'  => false,
                    'msg' => $validator->errors()->first(),
                ])->setStatusCode(422);
            }
            $media = uploadMedia(
                $this->request->file('file.0'),
                config('app.media.competitions'),
                $this->request->get('description')
            );
            // تصویر جدید مسابقه منتشر شده تا تایید مدیریت در گالری عمومی نمایش داده نمی‌شود
            $approvalService = app(CompetitionApprovalService::class);
            $hold            = $approvalService->mustHoldChanges($competition, $this->user);
            $competition->meta()->create([
                'key'   => $hold ? CompetitionApprovalService::PENDING_GALLERY_KEY : 'gallery',
                'value' => $media->id,
            ]);
            if ($hold) {
                $approvalService->pendingRevision($competition, $this->user)->touch();
            }
            return response()->json([
                    'ok'     => true,
                    'result' => [
                        'id'          => $media->id,
                        'name'        => $media->name,
                        'description' => $media->description,
                        'size'        => $media->size(config('app.media.competitions.disk')),
                        'type'        => $media->type,
                        'url'         => $media->pathAsUrl(),
                        'pending'     => $hold,
                    ],
                    'msg'    => $hold ? 'تصویر پس از تایید مدیریت سایت نمایش داده می‌شود' : null,
                ]);
        }

        return [
                'ok'  => false,
                'msg' => 'در حال حاضر این امکان وجود ندارد',
            ];
    }
}
