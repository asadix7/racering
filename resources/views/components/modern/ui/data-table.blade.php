@props(['label','paginator'=>null])
<div {{ $attributes->class('ui-kit-data-table') }}>
    @isset($toolbar)<div class="ui-kit-table-toolbar">{{ $toolbar }}</div>@endisset
    <x-modern.ui.table :label="$label">
        <x-slot:head>{{ $head }}</x-slot:head>
        {{ $slot }}
    </x-modern.ui.table>
    @if ($paginator)<x-modern.navigation.pagination :paginator="$paginator" :label="$label" />@endif
</div>
