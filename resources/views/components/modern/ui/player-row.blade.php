@props(['name', 'username', 'avatar', 'role', 'score' => null, 'profileUrl' => null])
<li {{ $attributes->class('ui-player-row') }}>
    <div class="ui-player-identity">
        @if($profileUrl)<a class="ui-player-profile" href="{{ $profileUrl }}" data-public-native>
        @else<div class="ui-player-profile">@endif
            <img class="ui-player-avatar" src="{{ $avatar }}" alt="" width="44" height="44" loading="lazy" decoding="async">
            <span class="ui-player-name"><strong><bdi>{{ $name }}</bdi></strong>@if(filled($username))<small><bdi dir="ltr">{{ '@'.$username }}</bdi></small>@endif</span>
        @if($profileUrl)</a>@else</div>@endif
        <x-modern.ui.badge>{{ $role }}</x-modern.ui.badge>
    </div>
    <div class="ui-player-score" data-player-score>
        <span class="ui-muted">امتیاز بازی</span>
        @if($score !== null)
            <strong><x-modern.ui.icon name="medal" /><bdi>{{ number_format($score, floor($score) === $score ? 0 : 1) }}</bdi></strong>
        @else
            <span class="ui-muted">— <span class="ui-sr-only">امتیاز قابل نمایش نیست</span></span>
        @endif
    </div>
    @isset($actions)<div class="ui-player-actions">{{ $actions }}</div>@endisset
</li>
