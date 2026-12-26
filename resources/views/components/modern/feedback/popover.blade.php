@props(['id','label','variant'=>'secondary'])
<div {{ $attributes->class('ui-kit-popover') }} x-data="{ open: false, close(restore = false) { this.open = false; if (restore) this.$refs.trigger.focus(); } }" @click.outside="close()" @keydown.escape.stop="if (open) { close(true); $event.preventDefault(); }">
    <x-modern.ui.button :variant="$variant" x-ref="trigger" aria-controls="{{ $id }}" aria-expanded="false" ::aria-expanded="open" @click="open = !open">{{ $label }}<x-modern.ui.icon name="chevron-down" /></x-modern.ui.button>
    <div id="{{ $id }}" class="ui-kit-popover-panel" x-show="open" x-transition:enter="ui-motion-float-enter" x-transition:enter-start="ui-motion-float-start" x-transition:enter-end="ui-motion-float-end" x-transition:leave="ui-motion-float-leave" x-transition:leave-start="ui-motion-float-end" x-transition:leave-end="ui-motion-float-start" x-cloak>{{ $slot }}</div>
</div>
