<?php

namespace App\View\Components\Tournament\ResualtTab;

use Illuminate\View\Component;

class ShowMatchesOfSeason extends Component
{
    /**
     * @var mixed
     */
    public $season;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct($season)
    {
        //
        $this->season = $season;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\Contracts\View\View|\Closure|string
     */
    public function render()
    {
        return view('components.tournament.resualt-tab.show-matches-of-season');
    }
}
