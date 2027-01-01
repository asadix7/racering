@props(['name','game'=>null,'avatar'=>null,'href'=>null,'role'=>null,'memberCount'=>null,'selected'=>false])
{{-- Context facts are supplied explicitly by an authorized server-side caller. No implicit wallet or private model reads. --}}
<article data-team-context-card data-selected="{{ $selected ? 'true' : 'false' }}" {{ $attributes->class('ui-card ui-team-context-card') }}>
    <div class="ui-team-context-identity">
        @if ($avatar)<img src="{{ $avatar }}" alt="" width="48" height="48" loading="lazy" decoding="async">@else<x-modern.ui.avatar :name="$name" />@endif
        <div class="ui-team-context-text">
            <h3><bdi>{{ $name }}</bdi></h3>
            @if ($game)<p class="ui-muted"><bdi>{{ $game }}</bdi></p>@endif
            @if ($role !== null)<p class="ui-muted">نقش شما: <bdi>{{ $role }}</bdi></p>@endif
            @if ($memberCount !== null)<p class="ui-muted"><bdi>{{ number_format($memberCount) }}</bdi> عضو</p>@endif
        </div>
        @if ($selected)<x-modern.ui.badge tone="success">تیم منتخب</x-modern.ui.badge>@endif
    </div>
    @if ($href)<x-modern.ui.button variant="secondary" :href="$href" :aria-label="'مشاهده تیم '.$name">مشاهده تیم</x-modern.ui.button>@endif
    {{ $slot }}
</article>
