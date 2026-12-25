@props(['action', 'name' => 's', 'label' => 'جستجو', 'placeholder' => 'جستجو...', 'value' => ''])
<form method="GET" action="{{ $action }}" role="search" aria-label="{{ $label }}" {{ $attributes->class('ui-public-search') }}>
    <input class="ui-control" type="search" name="{{ $name }}" value="{{ $value }}" aria-label="{{ $label }}" placeholder="{{ $placeholder }}">
    <button class="ui-public-search-submit" type="submit" aria-label="{{ $label }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16 16 5 5"/></svg></button>
</form>
