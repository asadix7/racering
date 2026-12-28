@props(['title','description'=>null])
<section {{ $attributes->class('ui-discovery-header') }}>
    <div class="ui-discovery-heading">
        <div class="ui-discovery-copy">
            <h1>{{ $title }}</h1>
            @if ($description)<p>{{ $description }}</p>@endif
        </div>
        @isset($actions)<div class="ui-discovery-navigation">{{ $actions }}</div>@endisset
    </div>
    {{ $slot }}
</section>
