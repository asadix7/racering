<div class="comments__date-avatar comments__date-avatar--profile">
    <figure>
        <a href="{{$user->url()}}">
            <img src="{{$user->avatar('small')}}" alt="{{$user->displayName()}}" title="{{$user->displayName()}}"  onerror="this.src='/assets/img/default.jpg'">
        </a>
    </figure>
    <div class="comments__date">
        <em>{{$time->format('j')}}</em>
        <span>{{$time->format('%B')}}</span>
        <span>{{$time->format('Y')}}</span>
    </div>
</div>