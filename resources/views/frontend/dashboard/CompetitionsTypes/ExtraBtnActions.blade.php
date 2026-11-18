<?php
/** @var \App\Models\Competition\Competition $competition */
use App\Competition\CompetitionStrategyFactory;

?>
@if($competition->canManage('start_end'))



@if($competition->isLeague())

    @if(true)
        <button type="submit" data-action="drawLeague" onclick="actions(this)"
                class="info" {{!  $competition->canDrawing()  ?'disabled':''}}>قرعه کشی و هفته بندی
        </button>
    @endif

@endif

@if($competition->isGrouping())


    {{--
        TODO:
    $competition->canStart()
    --}}
    @if(true)
        <button type="submit" data-action="makeGroups" onclick="actions(this)"
                class="info" {{!  $competition->canGrouping()  ? 'disabled': ''}}>گروه بندی
        </button>
    @endif

    @if($competition->step == CompetitionStrategyFactory::FinishGroupingMatchesStep)

        <button type="submit" data-action="{{ $competition->ShuffleActionType() }}" onclick="actions(this)"
                class="info" {{ !$competition->canShuffle() ? 'disabled' : ''}}>قرعه کشی چارت حذفی
        </button>
    @endif

@endif




@if($competition->isElimination() )

    <button type="submit" data-action="{{ $competition->ShuffleActionType() }}" onclick="actions(this)"
            class="info" {{ !$competition->canShuffle() ? 'disabled' : ''}}>قرعه کشی چارت حذفی
    </button>

@endif
@endif
