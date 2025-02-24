<?php

namespace App\View\Components;

use App\Models\Competition\Competition;
use Illuminate\View\Component;

class TournamentAwardTab extends Component
{
    /**
     * @var mixed
     */
    private Competition $competition;

    public $medals;
    public $awards;


    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct(Competition $competition)
    {
        //
        $this->competition = $competition;

        $this->awards = collect([]);

        $this->medals = $this->competition->medals()->with('participant.participant')
                                    ->get()->sortBy("participant.placement");


        $prizes       = $this->competition->prizes();
        $this->awards = (is_null($prizes) || empty(json_decode($prizes->value))) ? collect([]) : collect(json_decode($prizes->value, true));


        if (($this->medals)->isEmpty()) {
        }
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\Contracts\View\View|\Closure|string
     */
    public function render()
    {
        return view('components.tournament-award-tab');
    }
}
