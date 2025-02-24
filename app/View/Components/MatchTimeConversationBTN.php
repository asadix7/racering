<?php

namespace App\View\Components;

use Illuminate\View\Component;

class MatchTimeConversationBTN extends Component
{
    public $competition;
    public $match;
    public $matchTimeConversations;
    public $lastMatchTimeConversations;
    public $currentUser;
    public $conversationState;

    public function __construct($competition, $match, $currentUser, $conversationState)
    {
        $this->competition       = $competition;
        $this->match             = $match;
        $this->currentUser       = $currentUser;
        $this->conversationState = $conversationState;

        $this->matchTimeConversations     = $match->getMatchTimeConversationTable()->pluck(null, "user_id");
        $this->lastMatchTimeConversations = $match->matchTimeConversations()->latest()->first();
    }



    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\Contracts\View\View|\Closure|string
     */
    public function render()
    {
        return view('components.match-time-conversation-b-t-n');
    }
}
