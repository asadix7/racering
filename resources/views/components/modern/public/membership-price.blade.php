@props(['amount'])
<span {{ $attributes->class('ui-muted tw:text-sm') }} data-membership-price>
    @if ($amount === 0)
        <x-modern.ui.badge>عضویت رایگان</x-modern.ui.badge>
    @else
        <strong>{{ number_format($amount) }}</strong> تومان / سال
    @endif
</span>
