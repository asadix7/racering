@props(['id','text','label'=>'اطلاعات بیشتر'])
<span {{ $attributes->class('ui-kit-tooltip') }} x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" @keydown.escape.stop="open = false">
    <x-modern.ui.button variant="ghost" :aria-label="$label" aria-describedby="{{ $id }}" @focus="open = true" @blur="open = false" @click="open = !open"><x-modern.ui.icon name="circle-alert" /></x-modern.ui.button>
    <span role="tooltip" id="{{ $id }}" class="ui-kit-tooltip-panel" x-show="open" x-transition:enter="ui-motion-float-enter" x-transition:enter-start="ui-motion-float-start" x-transition:enter-end="ui-motion-float-end" x-transition:leave="ui-motion-float-leave" x-transition:leave-start="ui-motion-float-end" x-transition:leave-end="ui-motion-float-start" x-cloak>{{ $text }}</span>
</span>
