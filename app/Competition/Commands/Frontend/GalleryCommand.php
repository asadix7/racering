<?php

namespace App\Competition\Commands\Frontend;

use App\Competition\Commands\Traits\CompetitionMatchesTrait;
use App\Competition\Interfaces\Command;
use App\Models\Competition\Competition;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class GalleryCommand implements Command
{
    use CompetitionMatchesTrait;

    public const GALLERY_PER_PAGE = 7;


    protected $user;
    protected $request;
    private $selectedTime;

    /**
     * @param  Request  $request
     * @param  Competition $competition
     * @return array
     */

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function execute($competition)
    {
        $this->user = Auth()->user();

        $this->intiValidator();

        $page            = !is_null($this->request) && $this->request->filled('page') ? (int) $this->request->get('page') : 1;
        $perPage         = self::GALLERY_PER_PAGE;
        $skip            = $page * $perPage - $perPage;
        $results         = ['ok' => true];
        $results['data'] = $competition->gallery()->skip($skip)->take($perPage)->get()
            ->map(function ($meta) {
                $isVid = $meta->media->type() === 'video';
                return [
                    'id'       => $meta->media->id,
                    'original' => $meta->media->url(),
                    'type'     => $meta->media->type(),
                    'isVideo'  => $isVid,
                    'typeIcon' => $meta->media->typeIcon(),
                    'htmlTag'  => $meta->media->htmlTag('gallery-preview'),
                ];
            })->toArray();

        return $results;
    }

    private function intiValidator()
    {
        $validator = Validator::make($this->request->all(), [
            'page' => ['nullable', 'integer'],
        ]);
        $validator->setAttributeNames([
            'reason' => 'شماره صفحه ',
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }
}
