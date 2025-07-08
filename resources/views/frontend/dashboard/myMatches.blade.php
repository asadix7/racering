@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.dashboard.layouts.master')
@section('title','برنامه بازی های من')
@section('content')
    <style>
        .tab-title__item{
            margin-left: 29px;
        }
        .tab-title .active{
            border-bottom: 2px solid #dd293f;
            color: #dd293f;
        }
        .message-body__header{
            font-size: 14px;
            font-weight: 700;
            margin-left: 29px;
            padding-bottom: 32px;
            transition: all .3s ease-in;
            color: #959ea6;
            font-weight: 700;
        }
        .showBTN{
            /*background: #fff7f7;*/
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

    <div class="matches-body">
        <div class="matches-body__header">
            <h4 class="header__text">برنامه بازی های من</h4>

            <div class="message-body__header-tabs" style=" flex-grow: 1;  margin-right: 49px;">
                <div class="tab-title" style=" align-items: center;  cursor: pointer;  display: flex; justify-content: flex-start;">


                    @foreach(config('app.competitionTypesSlug') as $type)

                    @if($type['type_id']  )
                            <div class="tab-title__item font-weight-bold {{ $requestData->get('type')   == $type['type_id']  ?  "active" : "" }}  "  >
                                <a href="{{route('dashboard.matches', ['type' => $type['type_id']])}}">{{@$type['name']}} </a>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>


            <form action="">
                <input type="hidden" value="{{$requestData->get('type') ?? "" }}" name="type">
                <label>
                    <input class="message-search__input font-weight-bold" value="{{$requestData->get('s') ?? "" }}" name="s" type="search" placeholder="جستجو">
                </label>
                <button class="message-search__button bg-transparent" type="submit"><span class="icon-search"></span></button>
            </form>

        </div>
        <div class="matches-body__table"></div>
        <div class="matches-body__pagination"></div>
        <div id="set-time" class="overlay"></div>
        <div id="set-result" class="overlay"></div>

    </div>

@endsection




@section('script')


    {{-- Table Render --}}
     <script>
        const token = $('meta[name=csrf-token]').attr('content');

        let matchID = "<?php  echo $requestData->get('matchId') ?? 0;  ?>";

        let competitionsData = {'page': 1}
        $(document).ready(function(){
            const urlParams = new URLSearchParams(window.location.search);
            if(urlParams.has('s')){
                competitionsData.s = urlParams.get('s');
                $('.matches-body__header input.header__input').val(urlParams.get('s'));
            }
            ajaxCompetitions();
        });

        $(document).on('click','.matches-body__pagination li[data-page]',function(){
            //Paginate Tickets
            $('.matches-body').addClass('loading');
            competitionsData.page = $(this).data('page');
            ajaxCompetitions();
        });

        function showUserData(item) {
            console.log(item.matchInfo.guest);

            if(!item.matchInfo.guest.exists){
                return  "-";
            }
            return `  ${item.matchInfo.guest.displayName}<br>
                     (${item.matchInfo.guest.PlayerGameID})`;
        }

        function ajaxCompetitions(){
            ajaxLoadingTab('.matches-body__table');
            competitionsData.status = {{$requestData->get('status') ?? 0 }} ;
            competitionsData.matchId = matchID;
            competitionsData.type = {{ $requestData->get('type') ?? 0 }} ;
            $.ajax({
                url: `{{route('dashboard.matches.ajax')}}`,
                type: "GET",
                data: competitionsData,
                success: function (response){
                    let html = '';
                    if (response.items.length > 0){
                        html += `<ul class="matches-body__table-list">
                                    <li class="matches-body__table-item align-items-start">
                                        <h5 class="matches__item-head-name-match">نام مسابقه</h5>
                                        <h5 class="matches__item-head-name-game">بازی</h5>
                                        <h5 class="matches__item-head-type-game">میزبان</h5>
                                        <h5 class="matches__item-head-type-game">میهمان</h5>
                                        <h5 class="matches__item-head-date">آخرین زمان اعلام نتیجه</h5>
                                        <h5 class="matches__item-head-status">وضعیت</h5>
                                        <h5 class="matches__item-head-date"> زمان بازی </h5>
                                        <h5 class="matches__item-head-action text-center">ثبت نتیجه</h5>
                                        <h5 class="matches__item-head-action">اعتراض</h5>
                                    </li>`;

                        let rowCounter = (response.currentPage * response.perPage) + 1 - response.perPage;
                        response.items.forEach(function(item){
                            html += `<li class="matches-body__table-item">
                                        <div class="table-item__top match-item">
                                            <a data-value="نام مسابقه" href="${item.url}" class="table-item__top-name-match">${item.title}</a>
                                            <h4 data-value="جایزه" class="table-item__top-date table-item__top-name-game">${item.game.name}</h4>
                                            <h4 data-value="جایزه" class="table-item__top-date table-item__top-type-game">
                                                   ${item.matchInfo.host.displayName}<br>
                                                  (${item.matchInfo.host.PlayerGameID})
                                            </h4>
                                            <h4 data-value="میهمان" class="table-item__top-date table-item__top-participant">
                                                    `+showUserData(item)+`
                                            </h4>
                                            <h4 data-value="ددلاین"   class="table-item__top-date">${item.endTime}</h4>
                                            <h4 data-value="وضیعیت" class="table-item__top-date table-item__top-status">${item.statusText}</h4>


                                            <h4 data-value="زمان بازی" class="table-item__top-date align-items-center">
                                                 ${item.setMatchTimeConversationBtn}
                                            </h4>

                                             <div data-value="ثبت نتیجه"  class="table-item__top-rate" style="width: 6.2%;">
                                                 ${item.setMatchResultBtn}
                                            </div>

                                            <div data-value="ثبت اعتراض"  class="table-item__top-rate mr-auto text-center" style="font-size:13px;background: #fff7f7;">
                                                 ${item.setComplaintBtn}
                                            </div>

                                        </div>
                                    </li>`;



                            rowCounter++;
                        });
                        html += `</ul>`;
                        generatePagination('.matches-body__pagination',response.currentPage,response.perPage,response.countAll);
                        $(`.matches-body__table`).html(html);
                    }
                    else {
                        $(`.matches-body__table`).html($('.empty-container').html());
                        $(`.matches-body__pagination`).html('');
                    }
                    $('.matches-body').removeClass('loading');
                },
                error: function (xhr){
                    showError(xhr.status);
                    $('.matches-body').removeClass('loading');
                }
            });
        }


        const confirmables = {
            start: {
                icon: 'info',
                title: 'آیا از شروع زودهنگام مسابقه اطمینان دارید ؟',
                text: 'مسابقه بطور خودکار در زمان تعیین شده در تنظیمات شروع خواهد شد ، در صورت تایید این زمان درنظر گرفته نخواهد شد و مسابقه از زمان تایید درنظر گرفته میشود . دقت کنید که در صورت تایید امکان بازگشت و ثبت نام شرکت کننده جدید نخواهد بود !'
            },
            cancel: {
                icon: 'info',
                title: 'آیا از لغو مسابقه اطمینان دارید ؟',
                text: 'کارمزد از درآمد بدست آمده کم شده و به حساب شرکت کنندگان برگشت داده میشود'
            },
            shuffle: {
                icon: 'info',
                html: `<p style="font-weight: 600;font-size: 22px;padding-bottom: 5px;">چینش تمام مسابقات بصورت تصادفی انجام میشود</p><p style="font-weight: 800;font-size:17px;">این اقدام غیرقابل بازگشت است و در گزارشات مسابقه ثبت خواهد شد</p>`,
            },
            "new-step": {
                icon: 'info',
                html: `<p style="font-weight: 600;font-size: 22px;padding-bottom: 5px;">دقت کنید که تمامی نتایج به درستی ثبت شده باشد</p><p style="font-weight: 800;font-size:17px;">این اقدام غیرقابل بازگشت است و در گزارشات مسابقه ثبت خواهد شد</p>`,
            },
        };
        const callbacks = {
            "set-match-time": (elem,data,response) => {
                if (response.ok) {
                    setTimeout(() => {
                        location.reload(true);
                    }, 1000);
                }
            },
            "accept-match-time": (elem,data,response) => {
                if (response.ok) {
                    setTimeout(() => {
                        location.reload(true);
                    }, 1000);
                }
            },
        }
        function ajaxForm(form) {
            event.preventDefault();
            let action = $(form).attr('data-action');
            if (action in confirmables) {
                Swal.fire({
                    ...confirmables[action],
                    showCancelButton: true,
                    confirmButtonText: `تایید`,
                    cancelButtonText: `لغو`,
                }).then((result) => {
                    if (result.isConfirmed) {
                        formRequest(form, action);
                    }
                });
            } else {
                formRequest(form, action);
            }
        }

        function formRequest(form, action) {
            let fd = new FormData(form);
            fd.append('_token', token);
            fd.append('action', action);
            $.ajax({
                url: $(form).attr('action'),
                type: $(form).attr('method'),
                processData: false,
                contentType: false,
                data: fd,
                beforeSend: function () {
                    showLoader();
                },
                success: function (response) {
                    $('#add-participant').removeClass('active');
                    Swal.fire({
                        icon: response.ok ? 'success' : 'error',
                        title: response.msg,
                    });
                    if (action in callbacks) {
                        callbacks[action](form, fd, response);
                    }
                },
                error: function (xhr) {
                    showError(xhr.status);
                },
                complete: function () {
                    closeLoader();
                }
            });
        }

    </script>
    {{-- Table Render --}}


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
            const SetTimeForm = `  <form onsubmit="ajaxForm(this)" data-action="set-match-time"
                                action="${url}" method="POST">
                            <label>
                                 ${generalText}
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
            const SetAdminTimeForm = `  <form onsubmit="ajaxForm(this)" data-action="set-match-time"
                                action="${url}" method="POST">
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

                                      ${SetTimeForm}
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
                calendarType: 'gregorian',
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


    {{--Set Match Result --}}
    <script>
        // Set Match Result
        $(document).on('click', '.set-result', function () {
            const match = $(this);
            const id = $(this).data('id');
            const competitionType = parseInt($(this).data('ctype'));
            const result = JSON.parse(match.attr('data-result'));
            let popup = '#set-result';
            const cpId = match.attr('data-cpId');

            let url = '{{ route("dashboard.competitions.action",":id") }}';
            url = url.replace(':id', cpId);
            let haveBye = !(result.host.exists) || !(result.guest.exists);
            console.log(haveBye)
            console.log("result "+ (result.host.exists)+ "  " + (result.guest.exists));
            const html = `
            <div class="popup">
                <div class="content box-div">
                    <div class="box-div__header">
                        <h2>تعیین نتیجه مسابقه</h2>
                        <i class="icon-close"></i>
                    </div>
                    <div class="box-div__form">
                        <form onsubmit="ajaxForm(this)" data-action="set-result" action="${url}" method="POST">
                            <label>
                                شناسه مسابقه
                                <code>${id}</code>
                                <input type="hidden" name="match_id" value="${id}">
                            </label>
                            <label>
                                امتیازات کسب شده
                                <div class="set-score">
                                    <label>
                                      <span>
                                        ${result.host.exists ?
                `میزبان <a href="${result.host.url}">${result.host.displayName}</a>` :
                `میزبان ندارد`
            }
                                      </span>
                                        <input ${!result.host.exists ? `style="display:none" ` : `value="${result.host.score}"`}class="host_score" type="number" name="host_score">
                                    </label>
                                    <label>
                                      <span>
                                        ${result.guest.exists ?
                `میهمان <a href="${result.guest.url}">${result.guest.displayName}</a>` :
                `میهمان ندارد`
            }
                                      </span>
                                        <input ${!result.guest.exists ? `style="display:none" ` : `value="${result.guest.score}"`}class="guest_score" type="number" name="guest_score">
                                    </label>
                                    </div>
                            </label>
                            <label>
                                برنده مسابقه
                                <div class="choose-winner">
                                    ${result.host.exists ? `<input name="winner" id="host" value="host" ${result.winner === 'host' || !result.guest.exists ? 'checked' : ''} type="radio"/><label for="host">میزبان</label>` : ``}
                                    ${competitionType !== 1 && result.host.exists && result.guest.exists ? `<input name="winner" id="tie" value="tie" ${result.winner === 'tie' ? 'checked' : ''} type="radio"/><label for="tie">مساوی</label>` : ``}
                                    ${result.guest.exists ? `<input name="winner" id="guest" value="guest" ${result.winner === 'guest' || !result.host.exists ? 'checked' : ''} type="radio"/><label for="guest">میهمان</label>` : ``}
                                </div>
                            </label>
                            <label class="checkbox ended">
                                <input name="is_end" value="1" ${ (result.status.code === 5 || haveBye) ? 'checked' : ''} type="checkbox">
                                مسابقه به پایان رسید
                            </label>
                            <div class="actions">
                                <button class="success" type="submit">ثبت نتیجه</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>`;
            $(popup).html(html);
            showPopup(popup);
        });
        //Number Input Validation
        $(document).on('keypress', '.set-score input', function (event) {
            return /^[\-]?[\d]*[.\d]*?$/.test(`${this.value}${event.key}`);
        });
        //auto check winner
        $(document).on('change', '.set-score input', function () {
            let hostScore = $('.set-score input.host_score').val();
            let guestScore = $('.set-score input.guest_score').val();
            if (!isNaN(hostScore) && !isNaN(guestScore)) {
                hostScore = parseInt(hostScore);
                guestScore = parseInt(guestScore);
                if (hostScore > guestScore) {
                    $(`.choose-winner input#host`).prop('checked', true);
                } else if (hostScore < guestScore) {
                    $(`.choose-winner input#guest`).prop('checked', true);
                } else if (hostScore === guestScore) {
                    $(`.choose-winner input#tie`).prop('checked', true);
                }
            }
        });

    </script>

    {{--Set Match Result--}}


@endsection
