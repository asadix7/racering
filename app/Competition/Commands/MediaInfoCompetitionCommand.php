<?php

namespace App\Competition\Commands;

use App\Competition\Commands\Traits\CompetitionCommandsTrait;
use App\Competition\Interfaces\Command;
use App\Models\Competition\Competition;
use App\Rules\Media\GalleryFile;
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
                $gallery                     = $competition->gallery()->firstWhere(['value' => $this->request->get('id')]);
                $gallery->media->description = $this->request->get('alt');
                $gallery->media->save();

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
}
