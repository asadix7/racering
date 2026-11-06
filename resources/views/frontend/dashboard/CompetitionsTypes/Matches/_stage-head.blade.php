{{-- Stage header row (Figma 5480:219146 / 5418:59673): title + status chip on the right, actions on the left.
     Params: $title, $chip, $buttons = [['label','action','primary'=>bool,'disabled'=>bool,'dice'=>bool]] --}}
<div class="mgt-stage__top">
    <div class="mgt-stage__title">
        <h3>{{ $title }}</h3>
        @if(!empty($chip))<span class="mgt-chip">{{ $chip }}</span>@endif
    </div>
    @if(!empty($buttons))
        <div class="mgt-stage__actions">
            @foreach($buttons as $b)
                <button type="button" data-action="{{ $b['action'] }}" onclick="actions(this)"
                        class="mgt-btn {{ !empty($b['primary']) ? 'mgt-btn--primary' : 'mgt-btn--glass' }}" {{ !empty($b['disabled']) ? 'disabled' : '' }}>
                    {{ $b['label'] }}
                    @if(!empty($b['dice']))<img src="{{ asset('assets/img/mgt-dice.png') }}" alt="" width="20" height="20">@endif
                </button>
            @endforeach
        </div>
    @endif
</div>
