<style>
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
    .btn-success{
        color:#3daa4f;
    }
    .btn-warning{
        color:red;
    }

</style>
@php
    /** @var \App\Models\Competition\Grouping\GroupMatch $match */



@endphp


<div class="step-title mb-3">
    <button data-id="set-time-MatchTimeConversation"
            style="                padding: 10px 10px;
                border-radius: 5px;
font-weight: 600"
            class="set-time-MatchTimeConversation bg-info text-white info "
            data-cpid="{{$competition->id}}"
            data-mid="{{$match->id}}"
            data-end="{{$endTime ?? ""}}"
            data-state="{{$conversationState}}"
            data-pid="{{$currentUserParticipantID ?? "" }}"
            @php $text = "";  @endphp

            @foreach($matchTimeConversations as $userid => $MatchTimeConversation)
                @php
                    $playerName = $MatchTimeConversation->user->displayName();
                    $playerSuggestedTime = verta($MatchTimeConversation->start_at)->format('j F-Y - H:i') ;
                    $text .= "بازیکن $playerName  تاریخ $playerSuggestedTime رو پیشنهاد داده است ";
                @endphp
                data-user{{$userid}}="{{$playerSuggestedTime }}"
            @endforeach

            data-text="{{ $text }}"
            data-lastid="{{ $lastMatchTimeConversations->id ?? 0 }}"
            type="button ">تعیین زمان
    </button>
</div>


@once
    @push('MatchTimeConversation')
        {{--Set MatchTimeConversation Time--}}
        <script>
            //Set MatchTimeConversation Time
            $(document).on('click', '.set-time-MatchTimeConversation', function () {
                const match = $(this).parents('.match-item');
                const cpId = $(this).data('cpid');
                const id = $(this).data('id');
                const pid = $(this).data('pid');
                const mid = $(this).data('mid');
                const state = $(this).data('state');
                const text = $(this).data('text');
                const lastid = $(this).data('lastid');
                const deadLine = $(this).data('end');
                const start_at = match.data('start');
                let popup = '#set-time';

                let url = '{{ route("dashboard.matches.action", ['competition_id' => ":id" ]) }}';
                url = url.replace(':id', cpId);




                const deadlineText = `آخرین زمان مجاز ثبت نتیجه ` +deadLine;
                const generalText = `- زمان پیشنهادی برای مسابقه شما تنها یک مرتبه مجاز به مشخص کردن زمان هستید. حتما با حریف خود از طریق چت هماهنگی های لازم رو انجام دهید هرشخص فقط یکبار فرصت مشخص کردن زمان دارد و بعد از آن توسط برگزارکننده مشخص میشود.`;
                const organizerText = `- شما به عنوان برگزارکننده می‌توانید زمان این مسابقه را مشخص کنید. زمان انتخابی برای هر دو بازیکن ثبت می‌شود و به آن‌ها اطلاع داده خواهد شد.`;
                const generalOkkText = ` - درصورت موافق بودن با این زمان لطفا دکمه تایید رو برنید

                                     حتما با حریف خود از طریق چت هماهنگی های لازم رو انجام دهید`;
                const generalAdminText = `درصورت موافق بودن با این زمان لطفا دکمه تایید رو برنید.
     - در غیر این صورت درخواست مشخص کردن زمان توسط برگزار کننده را بدهید                            `;

                const SetAgreeWithThisTimeForm = ` <form onsubmit="ajaxForm(this)" data-action="accept-match-time"
                                    action="${url}" method="POST">
                                     <label> - ${text}  </label>
                                     <label>  ${generalOkkText}</label>
                                    <div class="actions">
                                        <button class="success" type="submit">تایید زمان پیشنهادی </button>
                                    </div>
                                     <input type="hidden" name="match_id" value="${mid}">
                                     <input type="hidden" name="participantId" value="${pid}">
                                     <input type="hidden" name="lastId" value="${lastid}">
                                </form>`;
                const buildSetTimeForm = (message) => `  <form onsubmit="ajaxForm(this)" data-action="set-match-time"  action="${url}" method="POST">
                            <label>
                                 ${message}
                            </label>
                               <label>
                                    <div id="timePicker"></div>
                               </label>
                            <div class="actions">
                                <button class="success" type="submit">تنظیم زمان</button>
                            </div>
                             <input type="hidden" name="match_id" value="${mid}">
                             <input type="hidden" name="participantId" value="${pid}">
                             <input class="pickedTime" type="hidden" name="start_at" value="${start_at}">
                        </form>`;
                const SetTimeForm = buildSetTimeForm(generalText);
                const SetOrganizerTimeForm = buildSetTimeForm(organizerText);
                const SetAdminTimeForm = `<form onsubmit="ajaxForm(this)"
                                data-action="set-match-time" action="${url}" method="POST">
                             <label>
                                 ${generalAdminText}
                             </label>
                             <div class="actions">
                                <button class="success" type="submit">درخواست تنظیم توسط برگزارکننده</button>
                             </div>
                             <input type="hidden" name="match_id" value="${mid}">
                             <input type="hidden" name="participantId" value="${pid}">
                             <input type="hidden" name="isThird" value="true">
                             <input class="pickedTime" type="hidden" name="start_at" value="${start_at}">
                        </form>`;
                switch (state) {
                    case 0:
                        html = `
            <div class="popup">
                <div class="content box-div">
                    <div class="box-div__header">
                        <h2>تعیین زمان بازی   </h2>
                        <h2>  ${deadlineText}   </h2>
                        <i class="icon-close"></i>
                    </div>
                    <div class="box-div__form">
                          ${SetTimeForm}
                    </div>
                </div>
            </div>`;
                        break;
                    case 1:
                        html = `
            <div class="popup">
                <div class="content box-div">
                    <div class="box-div__header">
                        <h2>تعیین زمان بازی   </h2>
                        <i class="icon-close"></i>
                    </div>
                    <div class="box-div__form">
                        ${SetAgreeWithThisTimeForm}
                        ${SetTimeForm}
                    </div>
                </div>
            </div>`;
                        break;
                    case 2:
                        html = `
            <div class="popup">
                <div class="content box-div">
                    <div class="box-div__header">
                        <h2>تعیین زمان بازی   </h2>
                        <i class="icon-close"></i>
                    </div>
                    <div class="box-div__form">
                        <form onsubmit="ajaxForm(this)" data-action="set-match-time" action="${url}"
                                method="POST">
                            <label> - ${text}  </label>
                            <label> - منتظر تایید حریف   </label>

                        </form>
                    </div>
                </div>
            </div>`;
                        break;
                    case 3:
                    case 4:
                        html = `
            <div class="popup">
                <div class="content box-div">
                    <div class="box-div__header">
                        <h2>تعیین زمان بازی   </h2>
                        <i class="icon-close"></i>
                    </div>
                    <div class="box-div__form">
                            <div class="actions">
                              ${SetAgreeWithThisTimeForm}
                            </div>
                            <div class="actions">
                               ${SetAdminTimeForm}
                            </div>
                    </div>
                </div>
            </div>`;
                        break;
                    case 5:
                        html = `
                    <div class="popup">
                        <div class="content box-div">
                            <div class="box-div__header">
                                <h2>تعیین زمان بازی   </h2>
                                <i class="icon-close"></i>
                            </div>
                            <div class="box-div__form">
                                <form  method="POST">
                                    <label> - ${text}  </label>
                                    <label> - منتظر ثبت زمان توسط برگزارکننده     </label>

                                </form>
                            </div>
                        </div>
                    </div>`;
                     break;
                    case 6:
                        html = `
                        <div class="popup">
                            <div class="content box-div">
                                <div class="box-div__header">
                                    <h2>تعیین زمان بازی   </h2>
                                    <h2>  ${deadlineText}   </h2>
                                    <i class="icon-close"></i>
                                </div>
                                <div class="box-div__form">
                                    <label> - ${text}  </label>

                                      ${SetOrganizerTimeForm}
                                </div>
                            </div>
                        </div>`;
                        break;
                    default:
                    // code block
                }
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
        {{--Set MatchTimeConversation Time--}}
    @endpush
@endonce



