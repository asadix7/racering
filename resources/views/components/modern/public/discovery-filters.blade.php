@props(['action','label'=>'فیلترها'])
<x-modern.public.filters :action="$action" :label="$label" {{ $attributes->class('ui-discovery-filters') }}>
    {{ $slot }}
</x-modern.public.filters>
