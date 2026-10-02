<?php

namespace App\View\Components\blog;

use Illuminate\View\Component;

class SmallPostComponent extends Component
{
    public $post;

    public function __construct($post)
    {
        $this->post = $post;
    }

    public function render()
    {
        return view('components.blog.small-post');
    }


}
