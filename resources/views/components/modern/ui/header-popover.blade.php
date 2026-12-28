@props(['name','label','panelClass'=>''])
<div {{ $attributes->class('ui-header-popover') }} x-on:click.outside="closePanel('{{ $name }}')" x-on:keydown.escape.stop="if (panel === '{{ $name }}') { closePanel('{{ $name }}'); $refs.{{ $name }}Trigger.focus() }">
    <button type="button" class="ui-topbar-trigger" x-ref="{{ $name }}Trigger" aria-label="{{ $label }}" aria-controls="public-{{ $name }}-panel" x-bind:aria-expanded="panel === '{{ $name }}'" x-on:click="togglePanel('{{ $name }}')">{{ $trigger }}</button>
    <div id="public-{{ $name }}-panel" class="ui-header-panel {{ $panelClass }}" x-cloak x-show="panel === '{{ $name }}'" x-transition.opacity.duration.150ms>
        {{ $slot }}
    </div>
</div>
