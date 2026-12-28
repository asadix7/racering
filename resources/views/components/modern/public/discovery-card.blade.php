@props(['title','image'=>null,'href'=>null])
<x-modern.ui.entity-card :title="$title" :image="$image" :href="$href" :attributes="$attributes->class('ui-discovery-card ui-discovery-card--arena')">
    <x-slot:overlay>{{ $overlay ?? '' }}</x-slot:overlay>
    @isset($identity)<x-slot:identity>{{ $identity }}</x-slot:identity>@endisset
    {{ $slot }}
    <x-slot:actions><div class="ui-discovery-card-footer">{{ $footer ?? '' }}</div></x-slot:actions>
</x-modern.ui.entity-card>
