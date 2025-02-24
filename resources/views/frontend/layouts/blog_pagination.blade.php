<div class="col-xl-24 blog__pagination pb-5">
    <ul>
        <li class="blog__pagination-next {{$paginator->currentPage()!=1?'active':''}}">
            <a href="{{$paginator->previousPageUrl()}}">
                <i class="icon-arr-right-bold"></i>
            </a>
        </li>
        <?php
        $counter = $paginator->currentPage() - 2;
        $count   = $paginator->currentPage() + 4;
        ?>
        @while($counter <= $count)
            @if($counter >= 1 && $counter <= $paginator->lastPage())
                <li {{($paginator->currentPage() == $counter)?'class=active':''}}>
                    <a href="{{$paginator->url($counter)}}">{{$counter}}</a>
                </li>
            @endif
            <?php $counter++ ?>
        @endwhile
        <li class="blog__pagination-prev {{$paginator->currentPage()!=$paginator->lastPage()?'active':''}}">
            <a href="{{$paginator->nextPageUrl()}}">
                <i class="icon-arr-left-bold"></i>
            </a>
        </li>
    </ul>
</div>
