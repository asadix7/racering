<?php

namespace App\Competition\Commands\Frontend;

use App\Competition\Commands\Traits\CompetitionMatchesTrait;
use App\Competition\Interfaces\Command;
use App\Models\Competition\Competition;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AnnouncementsCommand implements Command
{
    use CompetitionMatchesTrait;

    public const ANNOUNCEMENTS_PER_PAGE = 15;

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
        $perPage         = self::ANNOUNCEMENTS_PER_PAGE;
        $page            = !is_null($this->request) && $this->request->filled('page') ? (int)$this->request->get('page') : 1;
        $skip            = $page * $perPage - $perPage;
        $results         = ['ok' => true];
        $results['data'] = $competition->announcements()->latest()->skip($skip)->take($perPage)->get()
            ->map(function ($item) {
                return [
                    'id'         => $item->id,
                    'title'      => @$item->data['title'],
                    'content'    => (string)@$item->data['content'],
                    'excerpt'    => \Illuminate\Support\Str::limit((string)@$item->data['content'], 100),
                    'created_at' => verta($item->created_at)->format('l n %B Y'),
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
