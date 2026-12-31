@props(['team', 'size' => 'md', 'href' => null, 'stretched' => false])
<div class="ui-public-team-identity" data-size="{{ $size === 'lg' ? 'lg' : 'md' }}">
    @if ($team->avatar_path)
        <img class="ui-public-team-avatar" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($team->avatar_path) }}" alt="تصویر تیم {{ $team->name }}" width="{{ $size === 'lg' ? 96 : 56 }}" height="{{ $size === 'lg' ? 96 : 56 }}" loading="{{ $size === 'lg' ? 'eager' : 'lazy' }}" decoding="async">
    @else
        <x-modern.ui.avatar :name="$team->name" :size="$size === 'lg' ? 'lg' : 'md'" />
    @endif
    <div class="ui-public-team-name">
        @if ($size === 'lg')
            <h1 dir="auto">{{ $team->name }}</h1>
        @else
            <h3 dir="auto">@if ($href)<a href="{{ $href }}" @class(['ui-card-stretched-link' => $stretched])>{{ $team->name }}</a>@else{{ $team->name }}@endif</h3>
        @endif
        @if ($team->game)<span class="ui-muted" dir="auto">{{ $team->game->faName ?: $team->game->name }}</span>@endif
        <span class="ui-muted"><bdi dir="ltr">{{ $team->username }}</bdi></span>
    </div>
</div>
