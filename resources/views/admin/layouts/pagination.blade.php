<ul class="pagination mt-4 mb-0 float-left">
    <li class="page-item page-prev{{$paginator->currentPage()==1?' disabled':''}}">
        <a class="page-link" href="{{$paginator->previousPageUrl()}}">قبلی</a>

    </li>
    <?php
    $counter = $paginator->currentPage() - 2;
    $count   = $paginator->currentPage() + 4;
    ?>
    @while($counter <= $count)
        @if($counter >= 1 && $counter <= $paginator->lastPage())
        <li class="page-item{{($paginator->currentPage() == $counter)?' active':''}}">
            <a class="page-link" href="{{ $paginator->url($counter) }}">{{$counter}}</a>
        </li>
        @endif
        <?php $counter++ ?>
    @endwhile
    <li class="page-item page-next{{$paginator->currentPage()==$paginator->lastPage()?' disabled':''}}">
        <a class="page-link" href="{{$paginator->nextPageUrl()}}">بعد</a>
    </li>
</ul>
