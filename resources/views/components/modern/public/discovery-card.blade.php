@props(['title','image'=>null,'href'=>null])
<x-modern.ui.entity-card :title="$title" :image="$image" :href="$href" {{ $attributes->class('ui-discovery-card ui-discovery-card--arena') }}>
    <x-slot:overlay>{{ $overlay ?? '' }}</x-slot:overlay>
    <x-slot:identity>
        @if (isset($identity))
            {{ $identity }}
        @else
            <h3 dir="auto">@if ($href)<a href="{{ $href }}">{{ $title }}</a>@else{{ $title }}@endif</h3>
        @endif
    </x-slot:identity>
    {{ $slot }}
    <x-slot:actions><div class="ui-discovery-card-footer">{{ $footer ?? '' }}</div></x-slot:actions>
</x-modern.ui.entity-card>
