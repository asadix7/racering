<?php

namespace App\View\Components\profile;

use App\Models\User;
use Illuminate\View\Component;

class reportBtn extends Component
{

    public  User $user;

    public function __construct($user)
    {
        $this->user = $user;
    }


    public function render()
    {
        return view('components.profile.report-btn');
    }
}
