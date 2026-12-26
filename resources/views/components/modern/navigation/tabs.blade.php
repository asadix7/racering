@props(['items', 'label' => 'بخش‌ها'])
<nav aria-label="{{ $label }}" {{ $attributes->class('ui-kit-tabs') }}>
    @foreach ($items as $item)
        <a href="{{ $item['href'] }}" @if (!empty($item['active'])) aria-current="page" @endif>{{ $item['label'] }}</a>
    @endforeach
</nav>
