@props(['items','label'=>'مسیر صفحه'])
<nav aria-label="{{ $label }}" {{ $attributes->class('ui-kit-breadcrumb') }}>
    <ol>
        @foreach ($items as $item)
            <li>@if (!$loop->first)<x-modern.ui.icon name="chevron-left" />@endif
                @if ($loop->last)<span aria-current="page">{{ $item['label'] }}</span>
                @else<a href="{{ $item['href'] }}">{{ $item['label'] }}</a>@endif
            </li>
        @endforeach
    </ol>
</nav>
