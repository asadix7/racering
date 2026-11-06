{{-- Empty state (Figma 5480:222221 / 5063:283618). Params: $title, $text, $action (data-action, optional), $actionLabel, $disabled --}}
<div class="mgt-emptystate">
    <img src="{{ asset('assets/img/mgt-empty-state.svg') }}" alt="" width="250" height="200">
    <div class="mgt-emptystate__text">
        <p class="mgt-emptystate__title">{{ $title }}</p>
        <p class="mgt-emptystate__sub">{{ $text }}</p>
    </div>
    @if(!empty($action))
        <button type="button" class="mgt-btn mgt-btn--primary mgt-btn--plain" data-action="{{ $action }}" onclick="actions(this)" {{ !empty($disabled) ? 'disabled' : '' }}>{{ $actionLabel }}</button>
    @endif
</div>
