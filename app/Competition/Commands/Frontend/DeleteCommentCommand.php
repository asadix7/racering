<?php

namespace App\Competition\Commands\Frontend;

use App\Competition\Commands\Traits\CompetitionMatchesTrait;
use App\Competition\Interfaces\Command;
use App\Models\Comment;
use App\Models\Competition\Competition;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DeleteCommentCommand implements Command
{
    use CompetitionMatchesTrait;

    public const COMMENTS_PER_PAGE = 15;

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

        $commentID =(int) $this->request->get("cmId",0);
        $comment =  Comment::query()->find($commentID);
        if (is_null($comment) || !$comment->canDelete()) {
            $result['ok']  = false;
            $result['msg'] = 'امکان حذف برای شما نیست ';
            return $result;
        }
        try {
            $comment->delete();
            $result['ok']  = true;
            $result['msg'] = 'با موفقیت انجام شد';
            return $result;

        }catch (\Exception $e){
            $result['ok']  = false;
            $result['msg'] = $e->getMessage(); // نمایش اخرین خطا
            return $result;
        }

    }

    private function intiValidator()
    {
        $validator = Validator::make($this->request->all(), [
            'page' => ['nullable', 'integer'],
            'did' => ['nullable', 'integer'],
            'cmId' => ['integer'],

        ]);
        $validator->setAttributeNames([
            'reason' => 'شماره صفحه ',
            'cmId' => 'شناسه نظر  ',
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

}
