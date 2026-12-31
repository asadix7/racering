@props(['name','label','enhanced'=>false,'searchable'=>true,'display'=>'compact'])
<div class="ui-glass-filter-select" @if($enhanced) x-data="glassSelect" data-display="{{ $display === 'tags' ? 'tags' : 'compact' }}" @endif>
    <select @if($enhanced) x-ref="select" data-searchable="{{ $searchable ? 'true' : 'false' }}" @endif {{ $attributes->merge(['name'=>$name,'aria-label'=>$label]) }}>{{ $slot }}</select>
</div>
