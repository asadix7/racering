@props(['label'])
<div role="region" aria-label="{{ $label }}" tabindex="0" {{ $attributes->class('ui-table-scroll') }}>
    <table class="ui-table">
        <caption class="ui-sr-only">{{ $label }}</caption>
        <thead>{{ $head }}</thead>
        <tbody>{{ $slot }}</tbody>
    </table>
</div>
