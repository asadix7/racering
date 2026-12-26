@props(['id','items','label'=>'بخش‌ها','variant'=>'segmented'])
@php($variant = in_array($variant, ['segmented','underline','pill','buttons'], true) ? $variant : 'segmented')
<div {{ $attributes->class('ui-kit-tab-panels') }} x-data="{ active: 0, select(index, focus = false) { this.active = index; if (focus) this.$nextTick(() => this.$refs.tabs.children[index].focus()); }, move(event, index) { const count = this.$refs.tabs.children.length; const rtl = getComputedStyle(this.$refs.tabs).direction === 'rtl'; let next; if (event.key === 'Home') next = 0; else if (event.key === 'End') next = count - 1; else if (event.key === 'ArrowRight') next = (index + (rtl ? -1 : 1) + count) % count; else if (event.key === 'ArrowLeft') next = (index + (rtl ? 1 : -1) + count) % count; else return; event.preventDefault(); this.select(next, true); } }">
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
        <section role="tabpanel" id="{{ $id }}-panel-{{ $loop->index }}" aria-labelledby="{{ $id }}-tab-{{ $loop->index }}" tabindex="0" x-show="active === {{ $loop->index }}" @if (!$loop->first) x-cloak @endif>{{ ${'panel'.$loop->index} ?? '' }}</section>
    @endforeach
</div>
