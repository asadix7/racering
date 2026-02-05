<div data-tabc="apps-b" data-parent="popular">
    {{-- bracket Alerts --}}
    @php
    if($competition->is_fake){
        $matches = App\Models\FakeMatch::where('competition_id',$competition->id)->get();
    }
    @endphp
    @if($matches->count() === 0)
    <div class="alert-top-beraket">
        <span><i class="icon-alert-tiangle"></i>هنوز مسابقه ای وجود ندارد</span>
    </div>
    @else
    @if($competition->status === 1)
    <div class="alert-top-beraket">
        <span><i class="icon-alert-tiangle"></i>این براکت پیش نمایش است و تا زمان شروع مسابقات قابل تغییر است .</span>
        <i class="icon-close close-alert-beraket"></i>
    </div>
    @endif
    @endif
    @if($matches->count() > 0)
    <div class="container" >
        <div class="brackets" id="draggable" style="cursor: move;user-select:none;position: relative;">
            @php($counter = 1)

            @if($competition->is_fake)
                @foreach($matches->when($competition->HasStepAble(), function ($collection) {
                    return $collection->groupBy('step')->map(function($stepMatches) {
                        return $stepMatches->sortBy('created_at');
                    });
                }, function ($collection) {
                    return collect([$collection]);
                }) as $step)
                    <div>

                        <header>مرحله {{$step->count() === 1 && $step->first()->is_final ?'فینال':($step->first()->is_third_place ? 'رده‌بندی' : number2string($loop->iteration))}}</header>
                        <ul>
                            @foreach($step as $match)


                                <li class="matchItem{{$match->is_final?' final': ($match->is_third_place ? ' semi-final' : '')}}" data-id="{{$match->id}}" data-number="{{$match->is_third_place ? '' :$counter}}">
                                    <div class="match">

                                        <div class="{{ $match->winner === $match->host_name?'winner-brackt':'loser-brackt' }}">
                                            {{$match->host_name}}
                                            <span class="score">{{$match->host_score}}</span>
                                            {!! (!$match->is_final and !$match->is_third_place) && $match->winner === $match->host_name?'<i class="icon-eleman2"></i>':'' !!}
                                        </div>

                                        <div class="{{ $match->winner === $match->guest_name?'winner-brackt':'loser-brackt' }}">
                                            {{$match->guest_name}}
                                            <span class="score">{{$match->guest_score}}</span>
                                            {!! (!$match->is_final and !$match->is_third_place) && $match->winner === $match->guest_name?'<i class="icon-eleman2"></i>':'' !!}
                                        </div>
                                    </div>
                                </li>
                                @php($counter++)
                            @endforeach
                        </ul>
                    </div>
                @endforeach

            @else

                @foreach($matches->when($competition->HasStepAble(), function ($collection) {
                                return $collection->groupBy('step')->map(function($stepMatches) {
                                    return $stepMatches->sortBy('created_at');
                                });
                            }, function ($collection) {
                                return collect([$collection]);
                            }) as $step)
                    <div>

                        <header>مرحله {{$step->count() === 1 && $step->first()->isFinal()?'فینال':($step->first()->is_third_place ? 'رده‌بندی' : number2string($loop->iteration))}}</header>
                        <ul>
                            @foreach($step as $match)


                                <li class="matchItem{{$match->isFinal()?' final': ($match->is_third_place ? ' semi-final' : '')}}{{$match->isRunning()?' playing':''}}" data-id="{{$match->id}}" data-number="{{$match->is_third_place ? '' :$counter}}">
                                    <div class="match">

                                        @if($match->has_host())
                                            <div class="{{ $match->winner === $match->host_id?'winner-brackt':'loser-brackt' }}">
                                                <em>{{$match->host->score()}}</em>
                                                <img src="{{$match->host->participant->avatar('xs')}}"  class="pic-abator-braket"  onerror="this.src='/assets/img/default.jpg'">
                                                {{$match->host->displayName()}}
                                                <span class="score">{{$match->host_score}}</span>
                                                {!! (!$match->isFinal() and !$match->is_third_place) && $match->winner === $match->host_id?'<i class="icon-eleman2"></i>':'' !!}
                                            </div>
                                        @else
                                            <div class="font-weight-bold text-center" style="color: rgb(98, 110, 123)">
                                                استراحت
                                            </div>
                                        @endif

                                        @if($match->has_guest())
                                            <div class="{{ $match->winner === $match->guest_id?'winner-brackt':'loser-brackt' }}">
                                                <em>{{$match->guest->score()}}</em>
                                                <img src="{{$match->guest->participant->avatar('xs')}}"  class="pic-abator-braket"  onerror="this.src='/assets/img/default.jpg'">
                                                {{$match->guest->displayName()}}
                                                <span class="score">{{$match->guest_score}}</span>
                                                {!! (!$match->isFinal() and !$match->is_third_place) && $match->winner === $match->guest_id?'<i class="icon-eleman2"></i>':'' !!}
                                            </div>
                                        @else
                                            <div class="font-weight-bold text-center" style="color: rgb(98, 110, 123)">
                                                استراحت
                                            </div>
                                        @endif
                                        @if($match->isRunning())
                                            <i class="icon-eleman1 online-play"></i>
                                        @endif
                                    </div>
                                </li>
                                @php($counter++)
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
    @endif
</div>
<script>
    // JavaScript to handle dragging
    const draggable = document.getElementById('draggable');
    let isDragging = false;
    let currentX;
    let currentY;
    let initialX;
    let initialY;

    // Mouse down event to start dragging
    draggable.addEventListener('mousedown', startDragging);

    function startDragging(e) {
        initialX = e.clientX - currentX;
        initialY = e.clientY - currentY;
        isDragging = true;

        // Add event listeners for dragging and stopping
        document.addEventListener('mousemove', drag);
        document.addEventListener('mouseup', stopDragging);
    }

    function drag(e) {
        if (isDragging) {
            e.preventDefault(); // Prevent default behaviors like text selection
            currentX = e.clientX - initialX;
            currentY = e.clientY - initialY;

            // Update the element's position
            draggable.style.left = currentX + 'px';
            // draggable.style.top = currentY + 'px';
        }
    }

    function stopDragging() {
        isDragging = false;
        // Remove event listeners when dragging stops
        document.removeEventListener('mousemove', drag);
        // document.removeEventListener('mouseup', stopDragging);
    }

    // Initialize position
    currentX = 0;
    currentY = 0;
    draggable.style.left = '0px';
    draggable.style.top = '0px';
</script>
<script>
    document.querySelectorAll('.matchItem[data-number]').forEach(outerDiv => {
        const num = parseInt(outerDiv.getAttribute('data-number'));
        const mod = num % 6; // Position in the 6-item cycle
        const innerDiv = outerDiv.querySelector('div'); // Target the inner div

        // Add the appropriate class based on modulo
        if (mod === 1 || mod === 2) {
            innerDiv.classList.add('blue');
            // outerDiv.classList.add('red');
        } else if (mod === 3 || mod === 4) {
            innerDiv.classList.add('green');
            // outerDiv.classList.add('blue');
        } else if (mod === 5 || mod === 0) {
            innerDiv.classList.add('red');
            // outerDiv.classList.add('green');
        }
    });
</script>