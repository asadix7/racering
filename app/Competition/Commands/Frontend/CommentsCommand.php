<?php

namespace App\Competition\Commands\Frontend;

use App\Competition\Commands\Traits\CompetitionMatchesTrait;
use App\Competition\Interfaces\Command;
use App\Models\Comment;
use App\Models\Competition\Competition;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CommentsCommand implements Command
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



        $page     = !is_null($this->request) && $this->request->filled('page') ? (int)$this->request->get('page') : 1;
        $perPage  = self::COMMENTS_PER_PAGE;
        $skip     = $page * $perPage - $perPage;
        $results  = ['ok' => true];
        $attachedCommentId = (int) $this->request->get("did") ?? 0;

        /** @var Competition $competition */

        $comments = $competition->comments()->where('publish', '1')->whereNull('parent_id');
        $countAll = $comments->count();

// کامنت مشخص شده را جداگانه پیدا می‌کنیم
        $highlightedComment = null;
        if ($attachedCommentId) {
            $highlightedComment = $competition->comments()->where('publish', '1')->where('id', $attachedCommentId)->first();
            if ($highlightedComment) {
                $comments->where('id',"!=" ,$attachedCommentId);
                $countAll--;
            }
        }

        switch ($this->request->get('sort')) {
            case 'oldest':
                $comments->oldest();
                break;
            case 'popular':
                $comments->withCount('likes')->orderByDesc('likes_count');
                break;
            default:
                $comments->latest();
        }


        $comments->skip($skip)->take($perPage);

        $commentItems = $comments->get()->map(function ($comment) {
            /** @var Comment $comment */
            return $comment->data();
        });

        // اضافه کردن کامنت مشخص شده به اول لیست فقط برای صفحه اول
        if ($page == 1 && $highlightedComment) {
            $results['data'][] = $highlightedComment->data();
        }
        $results['data'] = array_merge($results['data'] ?? [], $commentItems->toArray());
        $results['countAll'] = $countAll;
        $results['perPage']  = self::COMMENTS_PER_PAGE;
        $results['page']     = $page;
        return $results;



    }

    private function intiValidator()
    {
        $validator = Validator::make($this->request->all(), [
            'page' => ['nullable', 'integer'],
            'did' => ['nullable', 'integer'],

        ]);
        $validator->setAttributeNames([
            'reason' => 'شماره صفحه ',
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    private function old()
    {

        $page     = !is_null($this->request) && $this->request->filled('page') ? (int)$this->request->get('page') : 1;
        $perPage  = self::COMMENTS_PER_PAGE;
        $skip     = $page * $perPage - $perPage;
        $results  = ['ok' => true];
        /** @var Competition $competition */
        $comments = $competition->comments()->where(['publish' => '1'])->whereNull('parent_id');


        if (!is_null($this->request) && $this->request->get('sort') == 'oldest') {
            $comments->oldest();
        } elseif (!is_null($this->request) && $this->request->get('sort') == 'popular') {
            $comments->withCount('likes')->orderByDesc('likes_count');
        } else {
            $comments->latest();
        }
        $results['countAll'] = $comments->count();
        $results['perPage']  = self::COMMENTS_PER_PAGE;
        $results['page']     = $page;
        $results['data']     = $comments->skip($skip)->take($perPage)->get()->map(function ($item) {
            return $item->data();
        })->toArray();
        return $results;
    }
}
