<div class="matches-body" data-competition-type="{{$competition->type}}">

    @php
        // Group matches by bracket then step for double-elimination
        $allMatches = $competition->matches()->orderByRaw('ISNULL(end_at), created_at ASC')->get();
        $byBracket  = $allMatches->groupBy(['bracket','step']);
    @endphp

    @if($byBracket->isNotEmpty())
        @foreach($byBracket as $bracketName => $steps)
            <h3 class="mt-3 mb-2">{{ $bracketName === 'losers' ? 'براکت بازنده‌ها' : 'براکت برنده‌ها' }}</h3>

            @foreach($steps as $step => $matches)
                <div class="step-title mb-3">
                    <hr>
                    <button data-id="set-time-grouping" class="set-time-grouping" type="button" {{ $competition->canManage('set_time') ? '' : 'disabled' }}>
                        O�O1UOUOU+ O�U.OU+ U_OUOOU+ O"OO�UO U�OUO OUOU+ U.O�O-U,U�
                        @if($eliminationMatchesDeadLine[$step] ?? false)
                            &nbsp;<strong>{{  Pdate($eliminationMatchesDeadLine[$step]) }}</strong>
                        @endif
                    </button>
                    <hr>
                </div>
                <div class="match-item">
                    <div class="match-order">O�O�O�UOO"</div>
                    <div class="match-host">U.UOO�O"OU+</div>
                    <div class="match-guest">U.UOU�U.OU+</div>
                    <div class="match-time">O�U.OU+ O"O�U_O�OO�UO</div>
                    <div class="match-status">U^OO1UOO�</div>
                    <div class="match-actions">O1U.U,UOOO� U�O</div>
                </div>

                @php /** @var \App\Models\Traits\MatchModelTrait $match */ @endphp
                @foreach($matches as $match)
                    <div class="match-item {{$match->isEnd()?'ended':''}}" data-id="{{$match->id}}"
                         data-start="{{$match->timestamp()}}"
                         data-result='{{json_encode($match->result())}}'>
                        <div class="match-order">{{$loop->iteration}}</div>
                        <div class="match-host">
                            @if($match->has_host() && $host = $match->host()->first())
                                <a href="{{$host->participant->url()}}">{{$host->displayName()}}</a>
                            @endif
                        </div>
                        <div class="match-guest">
                            @if($match->has_guest() && $guest = $match->guest()->first())
                                <a href="{{$guest->participant->url()}}">{{$guest->displayName()}}</a>
                            @endif
                        </div>
                        <div class="match-time">{!! $match->time() !!}</div>
                        <div class="match-status">{!! $match->status() !!}</div>
                        <div class="match-actions">
                            <button class="set-time {{ $match->canSetTime() ? '':'disabled'}}" type="button">
                                {{is_null($match->start_at)?'O�O1UOUOU+ O�U.OU+':'O�O�UOUOO� O�U.OU+'}}
                            </button>
                            <button class="set-result {{$match->canSetResult() ? '':'disabled'}}" type="button">
                                {{$match->isEnd() ?'O�O�UOUOO� U+O�UOO�U�':'O�O1UOUOU+ U+O�UOO�U�'}}
                            </button>
                        </div>
                    </div>
                @endforeach
            @endforeach
        @endforeach
    @else
        <p>U.O3OO"U,U� OUO U^O�U^O_ U+O_OO�O_</p>
    @endif

</div>


@stack('MatchTimeConversation')

<script>
    //Set Match Time
    $(document).on('click', '.set-time-grouping', function () {
        const match = $(this).parents('.match-item');
        const id = $(this).data('id');
        const start_at = match.data('start');
        let popup = '#set-time';
        const html = `
    <div class="popup">
        <div class="content box-div">
            <div class="box-div__header">
                <h2>O�O1UOUOU+ O�U.OU+ U_OUOOU+ O"OO�UO U�OUO OUOU+ U.O�O-U,U�  </h2>
                <i class="icon-close"></i>
            </div>
            <div class="box-div__form">
                <form onsubmit="ajaxForm(this)" data-action="set-time" action="{{route('dashboard.competitions.action',$competition->id)}}" method="POST">
                    <label>
                        O�U.OU+ O'O�U^O1 U.O3OO"U,U�
                        <input class="pickedTime" type="hidden" name="start_at" value="${start_at}">
                        <div id="timePicker"></div>
                    </label>
                    <div class="actions">
                        <button class="success" type="submit">O�U+O,UOU. O�U.OU+</button>
                    </div>
                     <input type="hidden" name="match_id" value="set-time-grouping">

                </form>
            </div>
        </div>
    </div>`;
        $(popup).html(html);
        //datepicker for set time of matches
        $(popup).find('#timePicker').pDatepicker({
            inline: true,
            formatter: function (unix) {
                $('#set-time input.pickedTime').val(parseInt(parseInt(unix) / 1000));
            },
            calendarType: 'persian',
            toolbox: {
                calendarSwitch: {
                    enabled: true
                }
            },
            navigator: {
                scroll: {
                    enabled: false
                }
            },
            maxDate: new persianDate().add('month', 3).valueOf(),
            minDate: new persianDate().add('hour', 1).valueOf(),
            timePicker: {
                enabled: true,
                meridian: {
                    enabled: false
                },
                second: {
                    enabled: false
                }
            }
        });
        showPopup(popup);
    });
</script>

