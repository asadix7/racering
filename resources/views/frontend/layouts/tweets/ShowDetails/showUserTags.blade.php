
<div class="row" style="display: flex;">


@foreach(($tweet->content['userTags'] ?? []) as $userNameTaged)

        <div class=col-lg-1>
            <a href="/u/{{ $userNameTaged }}" class="mr-2" style="color:orangered">
                <b>@ {{ $userNameTaged }}</b>
            </a>
        </div>




@endforeach

</div>

