{{-- Same action buttons as the stage header, repeated at the bottom of the stage so long tables don't force scrolling back up.
     Params: $buttons (see _stage-head) --}}
@if(!empty($buttons))
    <div class="mgt-stage__foot">
        @foreach($buttons as $b)
            <button type="button" data-action="{{ $b['action'] }}" onclick="actions(this)"
                    class="mgt-btn {{ !empty($b['primary']) ? 'mgt-btn--primary' : 'mgt-btn--glass' }}" {{ !empty($b['disabled']) ? 'disabled' : '' }}>
                {{ $b['label'] }}
                @if(!empty($b['dice']))<img src="{{ asset('assets/img/mgt-dice.png') }}" alt="" width="20" height="20">@endif
            </button>
        @endforeach
    </div>
@endif
