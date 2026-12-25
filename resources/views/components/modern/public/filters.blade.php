@props(['action', 'label' => 'فیلترها'])
<form action="{{ $action }}" method="GET" aria-label="{{ $label }}" {{ $attributes->class('ui-public-filters') }}>
    {{ $slot }}
</form>
