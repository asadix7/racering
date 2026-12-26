@props(['id','label','variant'=>'secondary'])
<div {{ $attributes->class('ui-kit-popover') }} x-data="{ open: false, close(restore = false) { this.open = false; if (restore) this.$refs.trigger.focus(); } }" @click.outside="close()" @keydown.escape.stop="if (open) { close(true); $event.preventDefault(); }">
    <x-modern.ui.button :variant="$variant" x-ref="trigger" aria-controls="{{ $id }}" aria-expanded="false" ::aria-expanded="open" @click="open = !open">{{ $label }}<x-modern.ui.icon name="chevron-down" /></x-modern.ui.button>
    <div id="{{ $id }}" class="ui-kit-popover-panel" x-show="open" x-cloak>{{ $slot }}</div>
</div>
