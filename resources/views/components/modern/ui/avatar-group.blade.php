@props(['items','label'=>'اعضا','limit'=>5])
@php($limit = max(1,min(8,(int)$limit)))
<div {{ $attributes->class('ui-kit-avatar-group') }} role="group" aria-label="{{ $label }}">
    @foreach (array_slice($items,0,$limit) as $item)
        <span title="{{ $item['name'] }}" aria-label="{{ $item['name'] }}" role="img"><x-modern.ui.avatar :name="$item['name']" size="sm" /></span>
    @endforeach
    @if (count($items)>$limit)<span class="ui-kit-avatar-more" aria-label="{{ count($items)-$limit }} عضو دیگر"><bdi>+{{ count($items)-$limit }}</bdi></span>@endif
</div>
