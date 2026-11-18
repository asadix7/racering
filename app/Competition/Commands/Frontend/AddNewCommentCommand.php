<?php

namespace App\Competition\Commands\Frontend;

use App\Competition\Commands\Traits\CompetitionMatchesTrait;
use App\Competition\Interfaces\Command;
use App\Enums\UserRestrictionType;
use App\Events\UserTaged;
use App\Models\Competition\Competition;
use App\Models\Options;
use App\Models\User;
use App\Rules\Filtering;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Services\AntiSpamService;

class AddNewCommentCommand implements Command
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

        $spam = app(AntiSpamService::class)->check('comments', $this->request, implode('|', [
            $competition->id, $this->request->get('parent_id'), trim((string) $this->request->get('title')), trim((string) $this->request->get('content')),
        ]));
        if (!$spam['ok']) {
            if ($this->request->ajax()) return $spam;
            throw new Exception($spam['msg']);
        }


        $userTags = [];
        if ($this->request->filled('userTags')) {
            $userTags = $this->request->get('userTags');
        }
        $confirmation = config('app.comments.autoConfirm');

        $comment = $competition->comments()->create([
            'title'     => $this->request->get('title'),
            'content'   => strip_tags($this->request->get('content')),
            'user_tags' => $userTags,
            'parent_id' => $this->request->get('parent_id'),
            'user_id'   => auth()->id(),
            'publish'   => $confirmation,
        ]);

        if ($confirmation == 1) {
            event(new UserTaged($comment));
        }

        if ($this->request->ajax()) {
            $result['ok']   = true;
            $result['msg']  = 'نظر شما ثبت شد';
            $result['cmid'] = $comment->id;
            return $result;
        }
        return Redirect::back()->with('message', 'نظر شما ثبت شد');
    }

    private function intiValidator()
    {
        $commentsActivate = Options::firstWhere('key', 'commentsActivate');
        if ($commentsActivate->value != 1) {
            $this->handelError();
        }

        $validator = Validator::make($this->request->all(), [
            'title'       => ['nullable', 'string', 'max:255',new Filtering()],  // Allow 'nullable' for both fields
            'content'     => ['nullable', 'string', 'max:1024',new Filtering()],
            'parent_id'   => ['nullable', 'integer', 'exists:comments,id'],
            'user_tags'   => ['sometimes', 'array'],
            'user_tags.*' => [Rule::exists(User::class, 'username')],
        ]);

        $validator->sometimes('title', 'required_without:content', function ($input) {
            return empty($input->content);
        });

        $validator->sometimes('content', 'required_without:title', function ($input) {
            return empty($input->title);
        });



        if ($validator->fails()) {
            $this->handelValidationError($validator);
        }
    }

    private function handelError()
    {
        if ($this->request->ajax()) {
            throw new Exception('ارسال نظر غیرفعال می باشد');
        }
        return redirect()->route('dashboard')->withErrors(['error' => 'ارسال نظر غیرفعال می باشد']);
    }

    private function handelValidationError($validator)
    {
        if ($this->request->ajax()) {
            throw new Exception($validator->messages()->first());
        }
        return \redirect()->back()->withErrors($validator->errors());
    }

}
