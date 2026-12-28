@props(['variant'=>'arena'])
@if ($variant === 'arena')
    <div {{ $attributes->class('ui-public-backdrop') }} data-backdrop="arena" aria-hidden="true">
        <div class="ui-public-backdrop-photo"></div>
        <div class="ui-public-backdrop-glow"></div>
        <div class="ui-public-backdrop-fade"></div>
    </div>
@endif
