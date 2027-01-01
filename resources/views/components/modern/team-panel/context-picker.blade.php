@props(['id','items'=>[],'selected'=>null,'label'=>'تیم منتخب','allHref'=>null])
@php
    // Links are built by the authorized caller. The picker performs no lookup or permission inference.
    $items = collect($items)->filter(fn ($item) => is_array($item) && isset($item['value'], $item['label'], $item['href']) && is_string($item['href']))->values();
    $current = $items->first(fn ($item) => (string) $item['value'] === (string) $selected);
@endphp
<div data-team-context-picker {{ $attributes->class('ui-team-context-picker') }}>
    <details data-ui-action-menu class="ui-kit-action-menu">
        <summary class="ui-button" data-variant="secondary" aria-controls="{{ $id }}-options">
            <span><span class="ui-muted">{{ $label }}:</span> <bdi>{{ $current['label'] ?? 'انتخاب تیم' }}</bdi></span>
            <x-modern.ui.icon name="chevron-down" />
        </summary>
        <div id="{{ $id }}-options" class="ui-kit-action-menu-panel ui-team-context-options" role="group" aria-label="{{ $label }}">
            @forelse ($items as $item)
                <a class="ui-choice-card" href="{{ $item['href'] }}" @if((string)$item['value']===(string)$selected) aria-current="true" @endif>
                    <span><strong><bdi>{{ $item['label'] }}</bdi></strong>@if(!empty($item['game']))<small class="ui-muted"><bdi>{{ $item['game'] }}</bdi></small>@endif</span>
                    @if((string)$item['value']===(string)$selected)<x-modern.ui.icon name="check" />@endif
                </a>
            @empty
                <p class="ui-muted" role="status">تیمی برای انتخاب وجود ندارد.</p>
            @endforelse
            @if($allHref)<x-modern.ui.button variant="quiet" :href="$allHref">همه تیم‌های من</x-modern.ui.button>@endif
        </div>
    </details>
</div>
