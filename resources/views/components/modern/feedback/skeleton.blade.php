@props(['rows'=>3,'label'=>'در حال بارگذاری'])
<div role="status" {{ $attributes->class('ui-kit-skeleton') }}>
    <span class="ui-sr-only">{{ $label }}</span>
    @for ($i = 0; $i < max(1,min(8,(int)$rows)); $i++)
        <span aria-hidden="true"></span>
    @endfor
</div>
