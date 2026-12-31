@props(['name'=>'s','value'=>'','placeholder'=>'جستجو...','label'=>'جستجو'])
<label class="ui-glass-filter-search">
    <img src="{{ asset('assets/img/icons/filter-search.svg') }}" width="20" height="20" alt="">
    <input {{ $attributes->merge(['type'=>'search','name'=>$name,'value'=>$value,'placeholder'=>$placeholder,'aria-label'=>$label,'autocomplete'=>'off']) }}>
</label>
