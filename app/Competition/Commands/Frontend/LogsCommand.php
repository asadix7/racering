<?php

namespace App\Competition\Commands\Frontend;

use App\Competition\CompetitionLogLinkNormalizer;
use App\Competition\Commands\Traits\CompetitionMatchesTrait;
use App\Competition\Interfaces\Command;
use App\Enums\CompetitionLogStatus;
use App\Models\Competition\Competition;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LogsCommand implements Command
{
    use CompetitionMatchesTrait;

    public const LOG_PER_PAGE = 15;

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
        $perPage = self::LOG_PER_PAGE;
        $countAll = $competition->logs()->count();
        $page = !is_null($this->request) && $this->request->filled('page') ? (int)$this->request->get('page') : 1;

        $skip    = $page * $perPage - $perPage;
        $results = ['ok' => true];

        $results['data'] = $competition->logs()->orderByDesc('created_at')->skip($skip)->take($perPage)->get()
            ->map(function ($item) {
                return [
                    'id'      => $item->id,
                    'title'   => CompetitionLogStatus::getStatusName($item->type),
                    'content' => CompetitionLogLinkNormalizer::normalize(@$item->data),
                    //'photo' => is_null(@$item->data['photo'])?null:asset(@$item->data['photo']),
                    'time' => verta($item->created_at)->formatDifference(),
                ];
            })->toArray();
        $results = array_merge($results,['perPage' => $perPage,
            'countAll' => $countAll]);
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
    private function invokeSetTime(Request $request, Competition $competition)
    {
        if (isAdmin() || $competition->is_owner()) {
            $previous_id = $this->FinalTimeForMatchProcess($request, $competition);
        } else {
            $this->setMatchConversionProcess($request, $competition);
        }

        return [
            'ok'       => true,
            'isLeague' => $previous_id ?? 0,
            'msg'      => 'زمان موردنظر با موفقیت تنظیم شد',
            'time'     => verta($this->selectedTime)->format('Y-n-j H:i'),
        ];
    }
}
