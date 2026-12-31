@props(['name','label'])
<label class="ui-glass-filter-select">
    <select {{ $attributes->merge(['name'=>$name,'aria-label'=>$label]) }}>{{ $slot }}</select>
</label>
