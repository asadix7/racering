{{-- Winner card — same "champion" component as the awards page (dl-champion, dash-lists.scss).
     Expects $medal (with participant.participant) and $competition. --}}
@php
    $mp      = $medal->participant;
    $place   = (int) $mp->placement;
    $names   = [1 => 'قهرمانی', 2 => 'مقام دوم', 3 => 'مقام سوم'];
    $digits  = [1 => '۱', 2 => '۲', 3 => '۳'];
    $profile = $mp->isRegistered() ? $mp->participant->url() : '#';
    $avatar  = $mp->isRegistered() ? $mp->participant->avatar('xs') : asset('assets/img/default.jpg');
    $layer   = fn ($cls, $file) => '<span class="l ' . $cls . '"><img src="' . $ico($file) . '" alt=""></span>';
@endphp
<article class="dl-champion dl-champion--{{ $place }}">
    <div class="dl-champion__cover"><img src="{{ $mgtThumb }}" alt="" loading="lazy" onerror="this.style.display='none'"></div>
    <div class="dl-champion__hex">
        <div class="dl-champion__hex-frame"><img src="{{ $avatar }}" alt="{{ $mp->displayName(false) }}" onerror="this.src='/assets/img/default.jpg'"></div>
        <img class="dl-champion__hex-reflect" src="{{ $ico('dl-rank-reflect.svg') }}" alt="">
    </div>
    @if($place === 1)
        <div class="dl-champion__crown">@include('frontend.dashboard.partials.award-crown')</div>
    @elseif($place === 3)
        <div class="dl-champion__medal">@include('frontend.dashboard.partials.award-badge-third', ['p' => 'medal'])</div>
    @endif
    <div class="dl-champion__body">
        <div class="dl-champion__head">
            @if($place === 2)
                <span class="dl-champion__badge" aria-hidden="true">
                    <img class="l-bg th-d" src="{{ $ico('dl-rank-badge-bg.svg') }}" alt="">
                    <img class="l-bg th-l" src="{{ $ico('dl-rank-badge-bg-light.svg') }}" alt="">
                    {!! $layer('l-ribbon', 'dl-rank-badge-ribbon.svg') !!}
                    {!! $layer('l-shade', 'dl-rank-badge-shade.svg') !!}
                    {!! $layer('l-star', 'dl-rank-badge-star.svg') !!}
                    {!! $layer('l-mask', 'dl-rank-badge-mask.svg') !!}
                    {!! $layer('l-dot', 'dl-rank-badge-dot.svg') !!}
                    {!! $layer('l-line', 'dl-rank-badge-line.svg') !!}
                </span>
            @else
                <span class="dl-champion__badge dl-champion__badge--scaled">
                    @include('frontend.dashboard.partials.' . ($place === 1 ? 'award-badge-champion' : 'award-badge-third'), ['p' => $place === 1 ? 'cardfirst' : 'cardthird'])
                </span>
            @endif
            <h5 class="dl-champion__title">{{ $names[$place] ?? 'مقام ' . $place }}</h5>
        </div>
        @if($place === 1)
            <p class="dl-champion__game">{{ $mgtGame }}</p>
            <a class="dl-champion__name" href="{{ $profile }}">{{ \Illuminate\Support\Str::limit($mp->displayName(), 30) }}</a>
            <div class="dl-champion__divider"></div>
        @else
            <p class="dl-champion__game">{{ $mgtGame }}</p>
            <div class="dl-champion__divider"></div>
            <a class="dl-champion__name" href="{{ $profile }}">{{ \Illuminate\Support\Str::limit($mp->displayName(), 30) }}</a>
        @endif
    </div>
    <div class="dl-champion__rank"><span>رتبه</span><strong>{{ $digits[$place] ?? $place }}</strong><span>از {{ number_format($competition->filledCapacity()) }} شرکت کننده</span></div>
    <div class="dl-champion__actions">
        <a class="dl-champion__results" href="{{ $profile }}">مشاهده پروفایل</a>
        <button type="button" class="dl-champion__share" data-url="{{ $profile }}" aria-label="کپی لینک پروفایل" title="کپی لینک">
            <span class="dl-ico" style="--s:16px;--ico:url('{{ $ico('dl-share.svg') }}')"></span>
        </button>
    </div>
</article>
