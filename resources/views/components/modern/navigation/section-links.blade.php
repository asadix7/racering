@props(['items', 'label' => 'بخش‌های صفحه'])
<nav aria-label="{{ $label }}" class="ui-section-links">
    @foreach ($items as $item)
        <x-modern.ui.button variant="secondary" :href="'#'.$item['id']">{{ $item['label'] }}</x-modern.ui.button>
    @endforeach
</nav>
