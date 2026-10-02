<style></style>
@php
    /** @var \App\Models\Competition\Grouping\GroupMatch $match */
@endphp

<div class="step-title mb-3">

    @if(!$match->isEnd() || $is_owner)
        <button
                class="match-item set-result bg-success text-white
                 {{$match->isEnd()?'ended':''}}
                {{-- {{!$match->canSetResult()?'disabled':''}}--}}  "
                data-id="{{$match->id}}"
                data-mid="{{$match->id}}"
                data-ctype="{{$competition->type}}"
                data-cpId="{{$competition->id}}"
                data-ended="{{$match->timestamp()}}"
                data-start="{{$match->timestamp()}}"
                data-result="{{json_encode($match->result())}}"
                data-end="{{$endTime}}"
                type="button ">
            تعیین نتیجه
        </button>

    @else
        <button class=""
                type="button">-</button>

    @endif




</div>


