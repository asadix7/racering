@props(['id','items','label'=>'بخش‌ها','variant'=>'segmented'])
@php($variant = in_array($variant, ['segmented','underline','pill','buttons'], true) ? $variant : 'segmented')
<div {{ $attributes->class('ui-kit-tab-panels') }} x-data="atoritTabs">
    <div role="tablist" aria-label="{{ $label }}" class="ui-kit-tabs" data-variant="{{ $variant }}" x-ref="tabs">
        @foreach ($items as $item)
            <button type="button" role="tab" id="{{ $id }}-tab-{{ $loop->index }}" aria-controls="{{ $id }}-panel-{{ $loop->index }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? '0' : '-1' }}" :aria-selected="active === {{ $loop->index }}" :tabindex="active === {{ $loop->index }} ? 0 : -1" @click="select({{ $loop->index }})" @keydown="move($event, {{ $loop->index }})">
                @if (!empty($item['icon']))<x-modern.ui.icon :name="$item['icon']" />@endif
                <span>{{ $item['label'] }}</span>
                @isset($item['count'])<x-modern.ui.badge>{{ $item['count'] }}</x-modern.ui.badge>@endisset
            </button>
        @endforeach
    </div>
    @foreach ($items as $item)
        <section role="tabpanel" id="{{ $id }}-panel-{{ $loop->index }}" aria-labelledby="{{ $id }}-tab-{{ $loop->index }}" tabindex="0" x-show="active === {{ $loop->index }}" x-transition:enter="ui-motion-panel-enter" x-transition:enter-start="ui-motion-panel-start" x-transition:enter-end="ui-motion-panel-end" @if (!$loop->first) x-cloak @endif>{{ ${'panel'.$loop->index} ?? '' }}</section>
    @endforeach
</div>
