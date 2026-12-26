@props(['label'=>'در حال بارگذاری…'])
<div role="status" {{ $attributes->class('ui-kit-loading') }}><span aria-hidden="true"></span>{{ $label }}</div>
