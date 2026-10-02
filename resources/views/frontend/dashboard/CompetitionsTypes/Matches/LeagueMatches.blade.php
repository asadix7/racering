<style>
    .matches-body table, th, td {
        border: 1px solid #d7d6d6;
        padding: 15px;
    }
    .matches-body th {
        background-color: #E5E5E5;
    }
    .matches-body table {
        width: 98%;
        margin-bottom: 10px;
    }
    .bgColorNext {
        background-color: #78df78;
    }
    .box-of-weeks{
        display: flex;
        justify-content: space-between;
        padding: 7px;
    }
    .showBTN{
        background: #fff7f7;
        font-weight: 700;
        padding: 5px 10px;
        border-radius: 5px;
        transition: 0.2s ease all;
    }
    .info{
        color:#3d9baa;
    }

</style>
@php
    /**
     *  @var \App\Models\Competition\Grouping\GroupMatch $match
     *  @var \App\Models\Participant $participantObjectModel
     */
@endphp



<div class="matches-body" data-competition-type="{{$competition->type}}">

    <div class="step-title mb-3">
        <hr>
        تیم های حاضر

        <hr>
    </div>

    <div class="row">
        <table border="1">
            <thead>
            <tr>
                <th>ردیف</th>
                <th> تیم</th>
                <th> تعداد بازی</th>
                <th>تعداد برد</th>
                <th>تعداد باخت</th>
                <th>تعداد تساوی</th>
                <th>امتیاز</th>
                <th>تفاضل گل</th>
            </tr>
            </thead>
            <tbody>
            @foreach($participants as $participant)
            <?php
                $participantObjectModel = $participant["participant"]

            ?>
                <tr>
                    <td>{{$loop->iteration}}</td>
                    <td>{{$participant["Name"]}} </td>
                    <td>{{$participant["countOfGame"]}} </td>
                    <td >{{$participantObjectModel->countWins()}}</td>
                    <td >{{$participantObjectModel->countLoses()}}</td>
                    <td >{{$participantObjectModel->countDraws()}}</td>

                    <td>{{$participant["points"]}} </td>
                    <td>{{$participant["goalDifference"]}} </td>
                </tr>
            @endforeach



            <!-- ادامه ردیف‌ها -->
            </tbody>
        </table>
    </div>

    <div class="step-title mb-3">
        @if(count($leagueWeeks) > 0)
            <hr>
        کل بازی ها در {{count($leagueWeeks)}} هفته  و هر هفته شامل {{ count($participants) /2   }} بازی است
            <hr>
        @endif
    </div>




    @if( $leagueWeeks ??[] &&  count($leagueWeeks) > 0)
        <div class="row">
            @foreach($leagueWeeks as $leagueWeek)
                <div class="col-md-8">
                    <div class="box-of-weeks">
                        <span style="padding: 5px">هفته {{$leagueWeek->week}} </span>


                            <button
                                data-info="{{$leagueWeek->id}}"
                                data-id="set-time-grouping"
                                class="set-time-grouping showBTN"
                                type="button">

                                @if( !is_null($leagueWeek->end_at))
                                    {{verta($leagueWeek->end_at)->format('j F Y -H:i')}}
                                @else
                                    تعیین زمان پایان بازی ها
                                @endif
                            </button>

                        <button  type="button" data-action="showMatches"
                                onclick="actions(this)"
                                data-id="{{$leagueWeek->id}}"
                                class="info  showBTN showMatchesBTN" > مشاهده بازی ها
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif


    <div id="showMatch">

        {{-- This line dint work Load this data with AJAX --}}

        @if(count($groupMatches) > 0)

            @php($step=1)
            @foreach($groupMatches as  $matchesData)

                <div class="step-title">
                    <hr>
                    مسابقات گروه {{$matchesData['group_name']}}
                    <hr>
                </div>
                <div class="match-item  ended">
                    <div class="match-order">ترتیب</div>
                    <div class="match-host">میزبان</div>
                    <div class="match-guest">میهمان</div>
                    <div class="match-time">زمان برگزاری</div>
                    <div class="match-status">وضعیت</div>
                    <div class="match-actions">عملیات ها</div>
                </div>


                @foreach($matchesData['matches'] as  $match)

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
                            <?php

                        $MatchTimeConversations = $match->getMatchTimeConversationTable()->pluck(null, "user_id");
                        $lastMatchTimeConversations         = $match->matchTimeConversations()->latest()->first();
                        $setMatchTimeBtn                    = view('frontend.dashboard.CompetitionsTypes.MatchTimeConversationBTN', [
                            'competition'                => $competition,
                            'match'                      => $match,
                            'matchTimeConversations'     => $MatchTimeConversations,
                            'lastMatchTimeConversations' => $lastMatchTimeConversations,
                            'currentUser'                => $match->host->user,
                            'conversationState'          => $match->getMatchTimeConversationActionState($currentUser->id),
                        ]);
            ?>

                            {{$setMatchTimeBtn}}

                            </button>
                            <button class="set-result {{!$match->canSetResult()?'disabled':''}}"
                                    type="button">{{$match->isEnd()?'تغییر نتیجه':'تعیین نتیجه'}}</button>

                        </div>
                    </div>
                @endforeach

            @endforeach



        @else
            <div class="step-title">
                <hr>
                مسابقه ای وجود ندارد
                <hr>
            </div>
        @endif


    </div>


</div>


<script>
    //Set Match Time
    $(document).on('click', '.set-time-grouping', function () {
        const match = $(this).parents('.match-item');
        const id = $(this).data('id');
        const WeekId = $(this).data('info');
        const start_at = match.data('start');
        let popup = '#set-time';
        const html = `
            <div class="popup">
                <div class="content box-div">
                    <div class="box-div__header">
                        <h2>تعیین زمان پایان بازی های هفته </h2>
                        <i class="icon-close"></i>
                    </div>
                    <div class="box-div__form">
                        <form onsubmit="ajaxForm(this)" data-action="set-time" action="{{route('dashboard.competitions.action',$competition->id)}}" method="POST">
                            <label>
                                زمان شروع مسابقه
                                <input class="pickedTime" type="hidden" name="start_at" value="${start_at}">
                                <input class="" type="hidden" name="WeekId" value="${WeekId}">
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

