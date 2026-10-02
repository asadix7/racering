<div class="matches-body"
     data-competition-type="{{$competition->type}}">

    @if(count(($matchesList )) > 0)

         @foreach($matchesList as $step => $matches)

            <div class="step-title mb-3">
                <hr>
                <button data-id="set-time-grouping"
                        class="set-time-grouping"
                        type="button">تعیین زمان پایان بازی های این مرحله
                    @if($eliminationMatchesDeadLine[$step] ?? 0)
                        &nbsp;
                        <strong>
                            {{  Pdate($eliminationMatchesDeadLine[$step]) }}
                        </strong>
                    @endif
                </button>
                <hr>
            </div>
            <div class="match-item">
                <div class="match-order">ترتیب</div>
                <div class="match-host">میزبان</div>
                <div class="match-guest">میهمان</div>
                <div class="match-time">زمان برگزاری</div>
                <div class="match-status">وضعیت</div>
                <div class="match-actions">عملیات ها</div>
            </div>


        @php
          /** @var \App\Models\Traits\MatchModelTrait $match */

        @endphp
        @foreach($matches as  $match)




                <div class="match-item {{$match->isEnd()?'ended':''}}" data-id="{{$match->id}}"
                     data-start="{{$match->timestamp()}}"
                     data-result="{{json_encode($match->result())}}">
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
                        <button
                                class="set-time {{ $match->canSetTime() ? '':'disabled'}}"
                                type="button">{{is_null($match->start_at)?'تعیین زمان':'تغییر زمان'}}
                        </button>
                        <button class="set-result {{$match->canSetResult() ? '':'disabled'}}"
                                type="button">{{$match->isEnd() ?'تغییر نتیجه':'تعیین نتیجه'}}
                        </button>
                    </div>
                </div>

            @endforeach

        @endforeach
    @else
        <p>مسابقه ای وجود ندارد</p>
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
                <h2>تعیین زمان پایان بازی های این مرحله  </h2>
                <i class="icon-close"></i>
            </div>
            <div class="box-div__form">
                <form onsubmit="ajaxForm(this)" data-action="set-time" action="{{route('dashboard.competitions.action',$competition->id)}}" method="POST">
                    <label>
                        زمان شروع مسابقه
                        <input class="pickedTime" type="hidden" name="start_at" value="${start_at}">
                        <div id="timePicker"></div>
                    </label>
                    <div class="actions">
                        <button class="success" type="submit">تنظیم زمان</button>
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

