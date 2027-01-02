@props(['items', 'label' => 'بخش‌ها', 'variant' => null, 'async' => false])
@php($variant = in_array($variant, ['segmented','underline','pill','buttons'], true) ? $variant : null)
<nav @if ($async) data-async-links @endif @if ($variant) data-variant="{{ $variant }}" @endif aria-label="{{ $label }}" {{ $attributes->class('ui-kit-tabs') }}>
    @foreach ($items as $item)
        <a href="{{ $item['href'] }}" @if (!empty($item['active'])) aria-current="page" @endif @if(!empty($item['activePaths'])) data-async-active-paths="{{ json_encode($item['activePaths'], JSON_THROW_ON_ERROR) }}" @endif @if(!empty($item['crossShell'])) data-team-cross-shell @endif>@if (!empty($item['icon']))<x-modern.ui.icon :name="$item['icon']" />@endif<span>{{ $item['label'] }}</span>@isset($item['count'])<x-modern.ui.badge>{{ $item['count'] }}</x-modern.ui.badge>@endisset</a>
    @endforeach
</nav>
