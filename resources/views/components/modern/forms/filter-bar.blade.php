@props(['action','query'=>null,'searchName'=>'q','label'=>'جستجو','resetHref'=>null,'id'=>'filter-search'])
<form method="GET" action="{{ $action }}" {{ $attributes->class('ui-kit-filter') }}>
    <x-modern.forms.input :name="$searchName" :id="$id" :label="$label" :value="$query" type="search" />
    {{ $slot }}
    <div class="ui-kit-actions">
        <x-modern.ui.button type="submit"><x-modern.ui.icon name="search" />جستجو</x-modern.ui.button>
        @if ($resetHref)<x-modern.ui.button variant="ghost" :href="$resetHref">پاک کردن فیلترها</x-modern.ui.button>@endif
    </div>
</form>
