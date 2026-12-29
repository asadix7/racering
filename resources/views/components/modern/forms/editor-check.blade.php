@props(['kind'])
<div class="ui-editor-check" x-cloak x-show="checks['{{ $kind }}'].state" x-bind:data-state="checks['{{ $kind }}'].state" role="status" aria-live="polite">
    <span x-text="checks['{{ $kind }}'].message"></span>
</div>
