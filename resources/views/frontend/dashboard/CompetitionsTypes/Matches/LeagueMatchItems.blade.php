@php
    /** @var \App\Models\Competition\Grouping\GroupMatch $match */
@endphp


@if(count($matches) > 0)

    <div class="step-title">
        <hr>
        مسابقات هفته {{$matches[0]->leagueWeeks->week}}
        <hr>
    </div>
    <div class="match-item  ended">
        <div class="match-order">ترتیب</div>
        <div class="match-host">میزبان</div>
        <div class="match-guest">میهمان</div>
        <div class="match-time">زمان برگزاری</div>
        <div class="match-status">وضعیت</div>
        <div class="match-actions">عملیات ها</div>
    </div>
    @foreach($matches as  $match)
        <div class="match-item {{$match->isEnd()?'ended':''}}" data-id="{{$match->id}}"
             data-start="{{$match->timestamp()}}"
             data-result="{{json_encode($match->result())}}">
            <div class="match-order">{{$loop->iteration}}</div>


            <div class="match-host">
                @if($match->has_host() && $host = $match->host()->first())
                    <a href="{{$host->participant->url()}}">{{$host->displayName()}}</a>
                @endif
            </div>
            <div class="match-guest">
                @if($match->has_guest() && $guest = $match->guest()->first())
                    <a href="{{$guest->participant->url()}}">{{$guest->displayName()}}</a>
                @endif
            </div>

            <div class="match-time">{!! $match->time() !!}</div>
            <div class="match-status">{!! $match->status() !!}</div>
            <div class="match-actions">


                <button
                        class="set-time {{ (!$match->canSetTime() ||  $match->isEnd() )   ?'disabled':''}}"
                        type="button">{{is_null($match->start_at)?'تعیین زمان':'تغییر زمان'}}
                </button>

                <button class="set-result {{!$match->canSetResult()?'disabled':''}}"
                        type="button">{{$match->isEnd()?'تغییر نتیجه':'تعیین نتیجه'}}
                </button>

            </div>
        </div>
    @endforeach

@else
        <div class="step-title">
            <hr>
            مسابقه ای وجود ندارد
            <hr>
        </div>
@endif




