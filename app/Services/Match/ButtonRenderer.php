<?php

namespace App\Services\Match;

use App\Models\Competition\Competition;
use App\Models\Traits\MatchModelTrait;
use App\Models\User;
use App\Services\Complaint\ComplaintService;
use App\Services\Complaint\ComplaintServiceInterface;

class ButtonRenderer
{
    /**
     * @param  ComplaintService  $complaintService
     */
    public function __construct(
        protected ComplaintServiceInterface $complaintService,
    ) {
    }

    public function renderSetMatchTimeBtn($match, Competition $competition, $endTime, User $user)
    {
        /** @var MatchModelTrait $match */


        if (!$competition->is_online) {
            return "-";
        }


        if ($match->haveStartTime()) {
            return verta($match->start_at)->format('j F Y -H:i');
        }

        if (!$match->allowSetTime()) {
            return "-";
        }


        $matchTimeConversationsQuery = $match->getMatchTimeConversation();

        $matchTimeConversations = $matchTimeConversationsQuery->whereNotNull("start_at")->get()->pluck(null, "user_id");

        $lastMatchTimeConversations = $matchTimeConversationsQuery->whereNotNull("start_at")->first(); // کاهش یک کوئری

        $currentUserParticipantID = $match->getCurrentUserParticipantID($user->id);

        if ($competition->canManage(\App\Enums\CompetitionAdminPermission::SET_TIME->value)) {
            $conversationState = 6;
        } else {
            $conversationState = $match->getMatchTimeConversationActionState($user->id);
        }


        return view('components.match-time-conversation-b-t-n', compact(
            'competition',
            'match',
            'endTime',
            'currentUserParticipantID',
            'matchTimeConversations',
            'lastMatchTimeConversations',
            'user',
            'conversationState'
        ))->render();
    }

    public function renderSetResultBtn($match, Competition $competition, $endTime, User $user)
    {
        /** @var MatchModelTrait $match */

        if (!$competition->is_online) {
            return "-";
        }

        $isManager = $competition->canManage(\App\Enums\CompetitionAdminPermission::SET_RESULT->value);
        if ($match->canSetResult() && ($isManager || in_array($user->id, $match->getPlayerUserIDs()))
        ) {
            return view('frontend.dashboard.CompetitionsTypes.SetResultBTN', [
                'competition' => $competition,
                'is_owner'    => $isManager,
                'match'       => $match,
                'endTime'     => $endTime,
                'currentUser' => $user,
            ])->render();
        }

        return "-";
    }

    public function renderComplaintBtn($match, Competition $competition): string
    {
        /** @var MatchModelTrait $match */

        if (!$this->complaintService->canComplaint($competition, $match)) {
            return "";
        }

        $type = $match->getMatchTypeID();
        $link = route("dashboard.tickets.create", ["mid={$match->id}", "mty=$type", "cid={$competition->id}"]);

        return '<a data-value="نام مسابقه" href="' . $link . '" class= "btn btn-warning showBTN">ثبت اعتراض</a>';
    }
}
