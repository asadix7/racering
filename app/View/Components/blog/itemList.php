<?php

namespace App\View\Components\blog;

use Illuminate\View\Component;

class itemList extends Component
{

    public $posts;
    public $pagination;

    /**
     * Create a new component instance.
     *
     * @param \Illuminate\Pagination\LengthAwarePaginator $posts
     * @return void
     */
    public function __construct(LengthAwarePaginator $posts)
    {
        $this->posts = $posts;
        $this->pagination = $posts->links('frontend.layouts.blog_pagination');


    }


    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\Contracts\View\View|\Closure|string
     */
    public function render()
    {
        return view('components.blog.item-list');
    }
}
