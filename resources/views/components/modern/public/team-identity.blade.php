@props(['team', 'size' => 'md'])
<div class="ui-public-team-identity" data-size="{{ $size === 'lg' ? 'lg' : 'md' }}">
    @if ($team->avatar_path)
        <img class="ui-public-team-avatar" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($team->avatar_path) }}" alt="تصویر تیم {{ $team->name }}" width="{{ $size === 'lg' ? 96 : 56 }}" height="{{ $size === 'lg' ? 96 : 56 }}" loading="{{ $size === 'lg' ? 'eager' : 'lazy' }}" decoding="async">
    @else
        <x-modern.ui.avatar :name="$team->name" :size="$size === 'lg' ? 'lg' : 'md'" />
    @endif
    <div class="tw:min-w-0">
        <strong dir="auto" class="tw:block tw:break-words">{{ $team->name }}</strong>
        @if ($team->game)<span class="ui-muted" dir="auto">{{ $team->game->faName ?: $team->game->name }}</span>@endif
    </div>
</div>
