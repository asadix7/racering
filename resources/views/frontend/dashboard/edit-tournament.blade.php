@extends('frontend.dashboard.layouts.master')
@section('title',"مدیریت {$competition->title}")
@section('head')
    <link rel="stylesheet" href="https://cdn.map.ir/web-sdk/1.4.2/css/mapp.min.css">
    <link rel="stylesheet" href="https://cdn.map.ir/web-sdk/1.4.2/css/fa/style.css">

@endsection
@section('content')
    <style>
        .alert-primary {
            color: #004085;
            background-color: #cce5ff;
            border-color: #b8daff;
        }
        .alert {
            position: relative;
            padding: 0.75rem 1.25rem;
            margin-bottom: 1rem;
            border: 1px solid transparent;
            border-radius: 0.25rem;
        }



    </style>

    <div class="tickets-body edit-tournament">
        <div data-tabindex="edit">
            <div class="tickets-body__header">
                <div class="tickets-body__header-title">مدیریت مسابقه</div>
                <div class="tickets-body__header-tabs">
                    <div class="tab-title">
                        <div class="tab-title__item active" data-tab="manage" data-parent="edit">مدیریت
                        </div>
                        <div class="tab-title__item" data-tab="matches" data-parent="edit">مسابقات
                        </div>
                        <div class="tab-title__item" data-tab="gallery" data-parent="edit">گالری
                        </div>
                        <div class="tab-title__item" data-tab="settings" data-parent="edit">تنظیمات
                        </div>
                        <div class="tab-title__item" data-tab="announcements" data-parent="edit">اطلاع رسانی
                        </div>
                    </div>
                </div>
                <div class="tickets-body__header-left">
                    <a class="open-tournament" href="{{$competition->url()}}" target="_blank"
                       title="{{$competition->title}}">مشاهده مسابقه <span class="icon-eye"></span></a>
                </div>
            </div>
            <div class="tab-content">
                <div data-tabc="manage" data-parent="edit">
                    <div class="stats">
                        <div class="stats-item">
                            <span class="stats-title">وضعیت مسابقه</span>
                            <span class="stats-content">{{@$competition->status()['name']}}</span>
                        </div>
                        <div class="stats-item">
                            <span class="stats-title">نوع مسابقه</span>
                            <span

                                    class="stats-content">{{$competition->type()->get('name')}} -{{@$competition->is_public?'عمومی':'خصوصی'}} - {{@$competition->is_online?'آنلاین':'حضوری'}}</span>
                        </div>
                        @if(!$competition->is_fake)
                            <div class="stats-item">
                                <span class="stats-title">ظرفیت کلی</span>
                                <span class="stats-content">{{$competition->capacity}}</span>
                            </div>
                            <div class="stats-item">
                                <span class="stats-title">تعداد شرکت کننده ها</span>
                                <span class="stats-content">{{$competition->filledCapacity()}}</span>
                            </div>
                            <div class="stats-item">
                                <span class="stats-title">مبلغ کسب شده</span>
                                <span
                                        class="stats-content">{{($allEarned = $competition->allEarned()) == 0?'مبلغی کسب نشده': number_format($allEarned).' تومان'}}</span>
                            </div>
                            <div class="stats-item">
                                <span class="stats-title">مبلغ کل جایزه</span>
                                <span
                                        class="stats-content">{{($allPrize = $competition->allPrizes()) == 0?'بدون جایزه':$allPrize.' تومان'}}</span>
                            </div>
                        @endif
                    </div>
                    @if($competition->isEnd())
                        <div class="edit-form winners">
                            <div class="form-header">
                                <span class="section-title">برنده ها</span>
                            </div>
                            <div class="winners-body">
                                <div class="row p40">
                                    <div class="swiper">
                                        <div class="swiper-wrapper">
                                            @foreach($competition->medals()->with('participant.participant')->whereIn('type',['winner'])->get() as $medal)
                                                <div class="swiper-slide">
                                                    <div class="profile__rank-item">
                                                        <div class="profile__rank-item-img">
                                                            <div class="results_beraket">
                                                                <div class="results_beraket__top-left">
                                                                    <div class="profile__img">
                                                                        <figure><img src="{{$medal->participant->participant->avatar('xs')}}" alt="{{$medal->participant->displayName(false)}}" onerror="this.src='/assets/img/default.jpg'"></figure>
                                                                        <span class="profile__img-rate icon-rank-back2 rate-{{$medal->participant->placement}}">
                                                                            <span class="rate__icon icon-rank-front">
                                                                                <span class="rate__number"><em>{{$medal->participant->placement}}</em></span>
                                                                            </span>
                                                                        </span>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="profile__rank-item-name">
                                                            <a href="{{$medal->participant->participant->url()}}" title="{{$medal->participant->displayName(false)}}">
                                                                {{\Illuminate\Support\Str::limit($medal->participant->displayName(),20)}}
                                                            </a>
                                                        </div>
                                                        <div class="profile__rank-item-footer">
                                                            <div class="profile__rank-right">
                                                                <span>{{$medal->participant->score()}}</span>
                                                                <em>
                                                                    به عنوان
                                                                    <b>نفر {{$medal->participant->placement()}}</b>
                                                                    برنده شده است
                                                                </em>
                                                            </div>
                                                            <a href="{{$medal->participant->participant->url()}}" title="{{$medal->participant->displayName(false)}}">
                                                                <i class="icon-arr-left-border"></i>
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                        <div class="swiper-pagination"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                    @if(!$competition->is_fake)

                        <div class="edit-form players">
                            <div class="form-header">
                                <span class="section-title">شرکت کننده ها</span>
                                <div class="popup-button add-participant" data-show="#add-participant">
                                    <span>افزودن</span>
                                    <i class="icon-plus"></i>
                                </div>
                            </div>
                            <div class="players-body">
                                @if(count($participants) > 0)
                                    <div class="player-item">
                                        <div class="player-number">
                                            <span>رتبه</span>
                                        </div>
                                        <div class="player-name">
                                            <span>نام بازیکن/تیم</span>
                                        </div>
                                        <div class="player-status">
                                            <span>وضعیت بازیکن/تیم</span>
                                        </div>
                                        <div class="player-score">
                                            <span>امتیاز کلی</span>
                                        </div>
                                        <div class="player-actions">
                                            <span>عملیات ها</span>
                                        </div>
                                    </div>
                                    @foreach($participants as $participant)
                                        <div class="player-item" data-id="{{$participant->id}}">

                                            <div class="player-number">
                                                <span>{{$loop->iteration}}</span>
                                            </div>
                                            <div class="player-name">
                                                @if($participant->isRegistered())
                                                    <a href="{{$participant->participant->url()}}">{{$participant->displayName()}}</a>
                                                @else
                                                    <span>{{$participant->displayName()}}</span>
                                                @endif
                                            </div>
                                            <div class="player-status">
                                                <span>{{$participant->status()}}</span>
                                            </div>
                                            <div class="player-score">
                                            <span class="number">
                                                <i class="table-item__top-rate-icon icon-chart"></i>
                                                {{$participant->score()}}
                                            </span>
                                            </div>
                                            <div class="player-actions">
                                                @if($participant->isBan())
                                                    <button class="restriction" type="button" data-player="{{$participant->id}}"
                                                            data-action="unrestrict" {{$competition->isEnd()?'disabled':''}}>لغو محرومیت
                                                    </button>
                                                @else
                                                    <button class="restriction" type="button" data-player="{{$participant->id}}"
                                                            data-action="restrict" {{$competition->isEnd()?'disabled':''}}>محرومیت
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                @else
                                    <p>شرکت کننده ای وجود ندارد</p>
                                @endif
                            </div>
                        </div>
                        @if(count($invites) > 0)
                            <div class="edit-form invites">
                                <div class="form-header">
                                    <span class="section-title">دعوتنامه ها</span>
                                </div>
                                <div class="invites-body">
                                    <div class="invite-item">
                                        <div class="invite-number">
                                            <span>ردیف</span>
                                        </div>
                                        <div class="invite-name">
                                            <span>نام بازیکن/تیم</span>
                                        </div>
                                        <div class="invite-status">
                                            <span>وضعیت</span>
                                        </div>
                                        <div class="invite-actions">
                                            <span>عملیات ها</span>
                                        </div>
                                    </div>
                                    @foreach($invites as $invite)
                                        <div class="invite-item" data-id="{{$invite->id}}">
                                            <div class="invite-number">
                                                <span>{{$loop->iteration}}</span>
                                            </div>
                                            <div class="invite-name">
                                                {{$invite->invited->displayName()}}
                                            </div>
                                            <div class="invite-status">
                                                <span>{{$invite->status()}}</span>
                                            </div>
                                            <div class="invite-actions">
                                                @if($invite->status == 1)
                                                    <button type="button" data-id="{{$invite->id}}"
                                                            data-action="cancel-invite" onclick="actions(this)">لغو دعوتنامه
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        <div class="edit-form">
                            <div class="form-header">
                                <span class="form-title">عملیات ها</span>
                            </div>
                            <div class="form-body">

                                <div class="buttons">
                                    <button type="button" data-action="start" onclick="actions(this)"
                                            class="success" {{!$competition->canStart()?'disabled':''}}>شروع مسابقه
                                    </button>
                                    @if($competition->isHaveParticipant() and !auth()->user()->isAdmin())
                                        <button id="postpone-button" type="button"
                                                class="bg-warning text-white" {{!$competition->canUpdateStartAt() ?'disabled':''}}>تعویق مسابقه
                                        </button>
                                        <div id="postpone-competition" class="overlay">
                                            <div class="popup">
                                                <div class="content box-div">
                                                    <div class="box-div__header">
                                                        <h2>تعویق زمان شروع مسابقه</h2>
                                                        <i class="icon-close"></i>
                                                    </div>
                                                    <div class="box-div__form">
                                                        <label>
                                                            زمان جدید شروع مسابقه
                                                            <input type="text" class="startAt" placeholder="{{verta($competition->start_at)->format('H:i Y/n/j')}}">
                                                            <input type="hidden" class="startAtAlt" name="start_at" value="{{old('start_at',$competition->timestamp())}}">
                                                        </label>
                                                        <div class="custom-checkbox" style="width: 100%;
  margin-top: 10px;
  font-weight: bold;">
                                                            <div class="alert alert-primary" role="alert">
                                                                <strong>راهنما:</strong><br>
                                                                - زمان جدید باید حداقل ۱ ساعت از زمان فعلی فاصله داشته باشد.<br>
                                                                -شما فقط می توانید 3 بار تعویق انجام دهید و این تعویق ها به صورت افزایشی شامل کسر کارمزد از مبلغ بلوکه شده است.<br>
                                                                - تا الان {{$competition->start_at_update_count}} بار درخواست تعویق داده‌اید.<br>
                                                                - در صورت نیاز به توضیحات بیشتر، از طریق تیکت اطلاع دهید.
                                                            </div>
                                                        </div>
                                                        <div class="actions">
                                                            <button id="postpone" class="success" type="button">ثبت زمان جدید</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                    @endif
                                    @if($competition->canCancelAction())
                                        <button type="button" data-action="cancel" style=" "
                                                onclick="actions(this)"
                                                class="error" {{$competition->isCanceled() ?'disabled':''}}>لغو مسابقه
                                        </button>
                                    @endif

                                </div>


                                <div class="custom-checkbox">
                                    <div class="alert alert-primary" role="alert">
                                        برای شروع مسابقه باید گروه بندی یا قرعه کشی ها مشخص شده باشد
                                        <br>
                                        در صورت پایان زمان شروع مشخص شده و نداشتن گروه بندی باید زمان شروع را بروزرسانی کنید

                                    </div>

                                    <div class="alert alert-primary" role="alert">
                                        در صورت نیاز به تعویق مسابقه ، از طریق تیکت زمان جدید شروع مسابقه را اعلام نمایید.
                                    </div>
                                </div>
                            </div>
                            <!-- end of action buttons -->
                        </div>
                    @endif
                </div>
                <div data-tabc="matches" data-parent="edit">
                    @if(!$competition->is_fake)
                        <div class="edit-form">
                            <div class="form-header">
                                <span class="form-title">مسابقات</span>
                            </div>
                            <div class="form-body matches">

                                {!! $matchesView !!}
                            </div>
                        </div>
                        <div class="edit-form">
                            <div class="form-header">
                                <span class="form-title">عملیات ها</span>
                            </div>
                            <div class="form-body">
                                <div class="buttons">

                                    <button type="submit" data-action="new-step" onclick="actions(this)"
                                            class="success" {{!$competition->canMakeNewStep()?'disabled':''}}>
                                        {{ $makeNewStepBTNText  }}
                                    </button>


                                    <?php

                                    ?>

                                    {!! $extraBtnsActions !!}



                                </div>
                            </div>
                        </div>
                    @else

                        <button class="btn btn-success text-white font-weight-bold p-2 add-step-btn" style="border-radius: 5px;">اضافه کردن مرحله</button>
                        <div class="matches-body"
                             data-competition-type="{{$competition->type}}">
                            @if(count(($fakeMatches )) > 0)
                                @foreach($fakeMatches as $step => $matches)

                                    <div class="step-title mb-3" data-step="{{$step}}">
                                        <hr>
                                        <button
                                                class="set-time-grouping"
                                                type="button">مرحله  {{$loop->iteration}}
                                        </button>
                                        <hr>
                                    </div>
                                    <button class="btn btn-success text-white font-weight-bold p-2 add-new-match" style="border-radius: 5px;">
                                        اضافه کردن مسابقه

                                    </button>

                                    <div class="match-item justify-content-center">
                                        <div class="match-order">ترتیب</div>
                                        <div class="match-host">میزبان</div>
                                        <div class="match-time">امتیاز میزبان</div>
                                        <div class="match-guest">میهمان</div>
                                        <div class="match-time">امتیاز میهمان</div>
                                        <div class="match-status">وضعیت</div>
                                        <div class="match-actions">عملیات ها</div>
                                    </div>


                                    @php
                                        /** @var \App\Models\Traits\MatchModelTrait $match */

                                    @endphp
                                    @foreach($matches as  $match)




                                        <div class="match-item ended justify-content-center" data-id="{{$match->id}}"
                                             {{--data-start="{{$match->timestamp()}}"--}}
                                             data-result="{{json_encode($match->toArray())}}">
                                            <div class="match-order">{{$loop->iteration}}</div>
                                            <div class="match-host">
                                                <a href="#">{{$match->host_name}}</a>
                                            </div>
                                            <div class="match-host">
                                                <a href="#">{{$match->host_score}}</a>
                                            </div>
                                            <div class="match-guest">
                                                <a href="#">{{$match->guest_name}}</a>
                                            </div>
                                            <div class="match-guest">
                                                <a href="#">{{$match->guest_score}}</a>
                                            </div>
                                            {{--<div class="match-time">{!! $match->time() !!}</div>--}}
                                            <div class="match-status">
                                                @if ($match->winner === 'tie')
                                                    مساوی
                                                @else
                                                    <span class='d-block'>(<a class="winner-name" href="#"> <i class="icon-crown"></i> {{$match->winner}} </a>)</span>
                                                @endif

                                            </div>
                                            <div class="match-actions step-title"  data-step="{{$step+1}}">
                                                <button class="add-new-match"
                                                        type="button">تعیین نتیجه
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


                    @endif
                </div>
                <div data-tabc="gallery" data-parent="edit">
                    <div class="edit-form">
                        <div class="form-header">
                            <span class="form-title">
                                گالری رسانه ها
                                <div>
                            <small class="font-weight-bold">
                                (
                                فرمت های مجاز:
                                jpg, webp, jpeg, png, mp4, avi, mkv, jpg, mov)
                            </small>
                                </div>
                            </span>
                        </div>
                        <div class="form-body">
                            <input type="hidden" id="gallery-data" value="{{json_encode($gallery)}}">
                            {{--                             <form action="{{route('dashboard.competitions.action',[$competition->id,'action' => 'upload-media'])}}" class="dropzone" id="dropzonewidget">
                                                            @csrf
                                                        </form> --}}
                            <div id="dropzone" class="dropzone"></div>
                        </div>
                    </div>
                </div>
                <div data-tabc="settings" data-parent="edit">
                    <div class="edit-form">
                        <div class="form-header">
                            <span class="form-title">تنظیمات</span>
                        </div>
                        <div class="form-body">
                            <form method="POST"
                                  action="{{route('dashboard.competitions.action',[$competition->id,'action' => 'update-settings'])}}">
                                @CSRF
                                <input type="hidden" name="game_type" value="{{$competition->type}}">

                                <div class="fields">
                                    <label>
                                        نام مسابقه
                                        <input type="text" name="title" value="{{old('title',$competition->title)}}">
                                    </label>

                                    @if(isAdmin())
                                        <label id="form-match__address-label" class="admin-action">
                                            <span>
                                                <i class="icon-star-fill"></i>
                                                اسلاگ
                                            </span>
                                            <div class="form-match__address-container">
                                                <div class="slug-available"></div>
                                                <input id="form-match__address"
                                                       value="{{old('slug',$competition->slug)}}"
                                                       data-value="{{old('slug',$competition->slug)}}" name="slug"
                                                       type="text">
                                                <div class="form-match__address-domain">
                                                    <span>{{route('competitions.single','')}}/</span>
                                                </div>
                                                <div class="form-match__address-domain"
                                                     style="background-color: white;">
                                                    <button style="background-color: white;" id="copy-address-button">کپی</button>
                                                </div>
                                            </div>
                                        </label>
                                    @endif


                                    @if($competition->canChangeAwards())

                                        <div class="form-section-two__body">
                                            <div class="awards-notice">
                                                <span class="alert-icon icon-alert-circle"></span>
                                                <div>
                                                <span>
                                                    در صورتی که قصد تعیین جایزه دارید روی
                                                    <button class="addAward"
                                                            data-max="{{$maxAwards}}"
                                                            data-maxtotal="{{$MaxTotalAwards}}"
                                                            onclick="addAward()" type="button">
                                                        <span class="icon-plus"></span>
                                                    </button>
                                                    کلیک کنید (بر حسب تومان)
                                                </span>
                                                </div>
                                            </div>
                                            <div class="awards">
                                                @if(!is_null($competition->prizes()))
                                                    @foreach(collect(json_decode($competition->prizes()->value)) as $index => $award)
                                                        <label>جایزه نفر {{number2string($index+1)}}
                                                            <input class="input-text awards-input" name="awards[{{$index}}]"
                                                                   value="{{$award->amount ?? 0}}" type="number" step="1000">
                                                        </label>
                                                    @endforeach
                                                @endif
                                            </div>
                                        </div>
                                    @else
                                        <div class="custom-checkbox">
                                            <div class="alert alert-primary" role="alert">
                                                در صورت نیاز به تغییر جایزه پس از ثبت بازی ، نیاز است از طریق تیکت اطلاع دهید
                                            </div>
                                        </div>

                                    @endif


                                    <label>
                                        توضیحات مسابقه
                                        <textarea id="edit-description"
                                                  name="description">{{old('description',$competition->content)}}</textarea>
                                    </label>
                                    <label>
                                        قوانین مسابقه
                                        <textarea id="edit-rules"
                                                  name="rules">{{old('rules',$competition->rules())}}</textarea>
                                    </label>
                                    {{--     <label>
                                             ظرفیت شرکت کننده ها
                                             <input type="number" step="2" name="capacity"
                                                    value="{{old('capacity',$competition->capacity)}}">
                                         </label>--}}
                                    @if($user->isAdmin())
                                        <label>
                                            هزینه شرکت در مسابقه (تومان)
                                            <input type="text" name="entry_price" placeholder="0"
                                                   value="{{old('entry_price',$competition->entry_price)}}">
                                        </label>
                                    @else
                                        <div class="custom-checkbox">
                                            <div class="alert alert-primary" role="alert">
                                                در صورت نیاز به تغییر هزینه شرکت در مسابقه پس از ثبت بازی ، نیاز است از طریق تیکت اطلاع دهید
                                            </div>
                                        </div>
                                    @endif



                                    @if((!$competition->isStarted() && !$competition->isHaveParticipant() && $user->id ==$competition->user_id) || $user->isAdmin())
                                        <label {!! $user->isAdmin()?'class="admin-action"':'' !!}>
                                            {!! $user->isAdmin()?'<span><i class="icon-star-fill"></i> زمان شروع</span>':'زمان شروع' !!}
                                            <input type="text" class="startAt" placeholder="{{verta($competition->start_at)->format('H:i Y/n/j')}}">
                                            <input type="hidden" class="startAtAlt" name="start_at" value="{{old('start_at',$competition->timestamp())}}">
                                        </label>
                                    @endif
                                    <label  style="order:3" for="form-game__time-deadline">مهلت ثبت نام
                                        <div class="form-game__time">
                                            <input id="form-game__time-deadline" style="width:100%;"
                                                   value="{{is_null(old('registration_deadline'))?convert2persian(verta()->format('H:i Y/n/j')):convert2persian(old('registration_deadline'))}}"
                                                   type="text" placeholder="یک زمان برای مهلت ثبت نام انتخاب کنید.">
                                            <input type="hidden" class="registrationDeadlineAlt" name="registration_deadline" value="{{old('start_at',verta($competition->registration_deadline)->timestamp)}}">
                                        </div>
                                    </label>
                                    <label>
                                        پلتفرم ها
                                        <select id="form-game__platform-input" name="platforms[]" multiple>
                                            <option value="" disabled selected>پلتفرم را انتخاب کنید</option>
                                            @foreach($competition->game()->consoles()->get() as $console)



                                                <option  value="{{$console->id}}"
                                                         @if( in_array($console->id, $competition->consoles()->get()->pluck('id')->toArray()))
                                                         selected
                                                        @endif
                                                >{{$console->name('en')}}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                </div>

                                <div class="tournament-checkboxes">
                                    <div class="custom-checkbox">
                                        <input name="hasRetryChances" value="1" id="c4" data-max="{{$maxChances}}"
                                               {{ (bool)old('hasRetryChances') ? 'checked ': ''}}
                                               @if(!empty($competition->retryChances()))
                                               checked
                                               @endif
                                               type="checkbox">
                                        <label for="c4">شرکت کنندگان امکان خرید سهمیه داشته باشند</label>
                                    </div>

                                    <div class="chances_container">
                                        <div class="chances-notice">
                                            <span class="alert-icon icon-alert-circle"></span>
                                            <div>
                                                <span>
                                                    در صورتی که قصد قرار گرفتن سهمیه دارید روی
                                                    <button class="addChance" onclick="addChance()" type="button">
                                                        <span class="icon-plus"></span>
                                                    </button>
                                                    کلیک کنید (بر حسب تومان)
                                                    <span class="chances-description">
                                                        <em>مبلغ تعیین شده با مبلغ ورودی جمع خواهد شد</em>
                                                        <em>در صورت خالی گذاشتن فیلد در نظر گرفته نمیشود</em>
                                                    </span>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="chances">
                                            @foreach($retryChances as $index => $chance)
                                                <label>هزینه {{$index+1}} تلاش مجدد
                                                    <input class="input-text chances-input" name="retryChances[{{$index}}]" value="{{$chance}}" type="text">
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>

                                    @if( isAdmin())
                                        <div class="custom-checkbox d-flex">


                                            @if($competition->is_online)
                                                <div class="d-flex">
                                                    <input name="is_presence" value="0"
                                                           id="c33"  {{old('is_presence',$competition->is_online==1)? 'checked':''}}
                                                           type="radio">
                                                    <label for="c33">مسابقه آنلاین است</label>
                                                </div>
                                            @endif
                                            <div class="d-flex mr-5">
                                                <input name="is_presence" value="1" id="c3"
                                                       {{(bool)old('is_presence',!(bool)$competition->is_online) ? 'checked':''}} type="radio">
                                                <label for="c3">مسابقه حضوری است</label>
                                            </div>

                                        </div>

                                        <div class="address_containerss">

                                            <div class="is_presence" >
                                                <div class="address_field">
                                                    <label for="input-address">آدرس
                                                        <textarea id="input-address" maxlength="255" name="address" placeholder="آدرس محل برگزاری">{{old('address',$competition->address)}}</textarea>
                                                    </label>
                                                    <div class="search-results"></div>
                                                </div>
                                                <div class="map_field">
                                                    <div class="city_fields">
                                                        <label for="input-province">استان
                                                            <select id="input-province" name="province" onchange="getCities()">
                                                                <option value="" disabled selected>استان را انتخاب کنید</option>
                                                                @foreach($provinces as $province)
                                                                    <option value="{{$province->id}}" {{old('province',$competition->province_id) == $province->id?'selected':''}}>{{$province->name}}</option>
                                                                @endforeach
                                                            </select>
                                                        </label>
                                                        <label for="input-city">شهر
                                                            <select id="input-city" data-selected="{{old('city',$competition->city_id)}}" name="city">
                                                                <option value="" disabled selected>شهر را انتخاب کنید</option>
                                                            </select>
                                                        </label>
                                                    </div>
                                                    <div id="map"></div>
                                                    <input type="hidden" name="latitude" value="{{old('latitude',@$location['latitude']) ?? "32.63988080748667"}}">
                                                    <input type="hidden" name="longitude" value="{{old('longitude',@$location['longitude']) ?? "53.29493522644044"}}">
                                                    <p style="font-weight: bold;
  font-size: 14px;" class="text-secondary">برای انتخاب لوکیشن دقیق محل برگزاری میتوانید در دسکتاپ از دکمه های ترکیبی Ctrl+اسکرول موس و در موبایل و تبلت از زوم دو انگشتی استفاده کنید. و در انتها
                                                        روی محل مورد نظر کلیک کنید.</p>
                                                </div>
                                            </div>
                                        </div>

                                    @endif

                                    @include('frontend.dashboard.layouts.restrictions')

                                    {!! $ExtraData !!}


                                    @include('frontend.dashboard.layouts.checkBoxSections')



                                </div>
                                <div class="buttons">
                                    <button class="success" type="submit">ذخیره تنظیمات</button>
                                </div>

                                <div class="alert alert-primary" role="alert">
                                    در صورت ویرایش زمان شروع مسابقه ,  تغییرات پس از دو  دقیقه اعمال خواهد شد
                                </div>


                            </form>
                        </div>
                        <!-- end of settings -->
                    </div>
                </div>
                <div data-tabc="announcements" data-parent="edit">
                    <div class="edit-form">
                        <div class="form-header">
                            <span class="form-title">اطلاع رسانی</span>
                        </div>
                        <div class="form-body create-match-body__form">
                            <form class="form-game" method="post" action="{{route('dashboard.competitions.announcement')}}">
                                @CSRF
                                <div class="form-section-one">
                                    <div class="form-section-one__top">
                                        <label id="form-match__name-label" for="form-match__name">عنوان
                                            <input id="form-match__name" value="{{old('title')}}" name="title" type="text">
                                        </label>
                                    </div>
                                    <div class="form-section-one__bottom">
                                        <label id="create-match__textarea-label" for="create-match-tinymce">توضیحات </label>
                                        <textarea name="description" id="create-match-tinymce">{{old('description')}}</textarea>
                                    </div>
                                </div>
                                <div class="form-section-two__footer">
                                    <input type="hidden" value="{{$competition->id}}" name="competition_id">
                                    <button class="submit-button" type="submit">انتشار</button>




                                </div>
                            </form>

                        </div>
                        <!-- end of announcements -->
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div id="add-participant" class="overlay">
        <div class="popup">
            <div class="content box-div">
                <div class="box-div__header">
                    <h2>گزینه ای را انتخاب کنید</h2>
                    <i class="icon-close"></i>
                </div>
                <div class="box-div__steps">
                    <div class="step active first-step" data-step-section="select">
                        <button data-step-id="registered" type="button" class="switch-step registered">کاربر عضو
                            <span>{{config('app.name')}}</span> است
                        </button>

                    </div>
                    <div class="step" data-step="2" data-step-section="registered">
                        <div class="box-div__form">
                            <button data-step-id="select" type="button" class="switch-step return"><i
                                        class="icon-arr-right"></i> بازگشت
                            </button>
                            <form method="POST" data-action="invite" onsubmit="ajaxForm(this)" action="{{route('dashboard.competitions.action',$competition->id)}}">
                                <input name="type" type="hidden" value="registered">
                                <div class="invite-container">
                                    <label>
                                        ارسال دعوت نامه به کاربران
                                        <input id="invite_input" name="invite_to" placeholder="username" type="text">
                                        <input name="invite_type" value="User" type="hidden">
                                    </label>
                                    <ul class="invite-list">
                                    </ul>
                                </div>
                                <div class="actions">
                                    <button class="success" type="submit">دعوت به مسابقه</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="step" data-step="2" data-step-section="unregistered">
                        <button data-step-id="select" type="button" class="switch-step return"><i
                                    class="icon-arr-right"></i> بازگشت
                        </button>
                        <div class="box-div__form">
                            <form method="POST" data-action="invite" onsubmit="ajaxForm(this)"
                                  action="{{route('dashboard.competitions.action',$competition->id)}}">
                                <input name="type" type="hidden" value="unregistered">
                                <label>
                                    نام
                                    <input name="name" type="text">
                                </label>
                                <label>
                                    شماره تماس
                                    <input name="phone" type="number">
                                </label>
                                <div class="actions">
                                    <button class="info" type="submit">افزودن به مسابقه</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div id="set-time" class="overlay"></div>
    <div id="set-result" class="overlay"></div>
    <div id="set-media-info" class="overlay"></div>
    <div id="restrict-reason" class="overlay"></div>



@endsection





@section('script')

    <script type="text/javascript" src="https://cdn.map.ir/web-sdk/1.4.2/js/mapp.env.js"></script>
    <script type="text/javascript" src="https://cdn.map.ir/web-sdk/1.4.2/js/mapp.min.js"></script>

    @include('frontend.dashboard.Js.tournament_validations')

    @include('frontend.dashboard.Js.tournament_CheckAwards')

    <script>
        $(document).on('click', '.add-step-btn', function() {
            let stepNumber = $('.step-title').length + 1;

            const html = `
        <div class="step-title mb-3" data-step="${stepNumber}">
            <hr>
            <button
                    class="set-time-grouping"
                    type="button">
                مرحله ${stepNumber}
            </button>
            <hr>
        </div>
                                    <button class="btn btn-success text-white font-weight-bold p-2 add-new-match" style="border-radius: 5px;">

اضافه کردن مسابقه
</button>

    `;

            $('.matches-body').append(html);
        });
    </script>
    <script>
        $(document).on('click', '#postpone-button', function () {
            let popup = '#postpone-competition';
            showPopup(popup);
        });

        $(document).on('click', '#postpone', function () {
            let settingsForm = $('div[data-tabc="settings"] form');
            let formData = settingsForm[0];
            let startAt = $('input[name="start_at"]').val();
            settingsForm.append(`<input type="hidden" name="start_at" value=${startAt}>`)

            if (settingsForm.length) {
                settingsForm.submit();
            }
        });




        const token = $('meta[name=csrf-token]').attr('content');
        const competitionType = parseInt($('.matches-body').attr('data-competition-type'));




        //Invite Exists Users
        let container = ".invite-list";
        let typingTimer;
        let doneTypingInterval = 500;
        const invite_input = "#invite_input";

        $(invite_input).on('keyup', function () {
            clearTimeout(typingTimer);
            typingTimer = setTimeout(function () {
                let textContent = $(invite_input).val();
                if (textContent.length > 0) {
                    let usernameRegex = /^[a-zA-Z0-9]+$/;
                    if (usernameRegex.test(textContent)) {
                        searchUsers(invite_input);
                    } else if ($(container).is(":visible")) {
                        $(container).hide(100);
                    }
                } else if ($(container).is(":visible")) {
                    $(container).hide(100);
                }
            }, doneTypingInterval);
        }).on('keydown', function () {
            clearTimeout(typingTimer);
        });

        function searchUsers(element) {
            let value = $(element).val();
            let data = {'username': value};
            $.ajax({
                url: `{{route('api.users.search')}}`,
                type: "GET",
                data: data,
                success: function (response) {
                    let htmlRender = ``;
                    if (response.users.length) {
                        response.users.forEach(function (user, index) {
                            htmlRender += `<li data-value='${encodeURIComponent(JSON.stringify(user))}' onclick="setUserContent(this)" tabindex="${index}">
                                                <div class="avatar">
                                                    <img src="${user.avatar}">
                                                </div>
                                                <div class="info">
                                                    <span class="name">${user.displayName}</span>
                                                    <span class="username">${user.username.replace(value, `<b>${value}</b>`)}</span>
                                                </div>
                                                <span class="type">${user.type}</span>
                                            </li>`;
                        });
                        $(container).html(htmlRender);
                        if (!$(container).is(':visible')) {
                            $(container).show(100);
                        }
                    } else if ($(container).is(':visible')) {
                        $(container).hide(100);
                    }
                },
            });
        }

        function setUserContent(elem) {
            let data = JSON.parse(decodeURIComponent($(elem).data('value')));
            $(invite_input).val(data.username);
            if ($(container).is(":visible")) {
                $(container).hide(100);
            }
        }

        $(document).ready(function () {
            //datepicker for setting of match
            let pickerCount = 0;
                    @if((!$competition->isStarted() && !$competition->isHaveParticipant() && $user->id ==$competition->user_id) || $user->isAdmin() or $competition->isHaveParticipant() )

            const picker = $(".startAt").pDatepicker({
                    "format": "HH:mm YYYY/MM/DD",
                    formatter: function (unix) {
                        // $('.fields input.startAtAlt').val(parseInt(parseInt(unix) / 1000));
                        let self = this;
                        let pdate = new persianDate(unix);
                        pdate.formatPersian = this.persianDigit;
                        return pdate.format(self.format);
                    },
                    onSelect: function (unix) {
                        // Update the hidden input with the selected Unix timestamp (in seconds)
                        $('.startAtAlt').val(Math.floor(unix / 1000));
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
            $('.pwt-btn-calendar')[pickerCount].click();
            pickerCount++
            picker.setDate(parseInt($('.startAtAlt').val()) *1000 );
                    @endif

            const picker2 = $(".form-game__time #form-game__time-deadline").pDatepicker({
                    "format": "HH:mm YYYY/MM/DD",
                    formatter: function(unix){
                        // $('.form-game__time input.startAtAlt').val(parseInt(parseInt(unix) / 1000));
                        let self = this;
                        let pdate = new persianDate(unix);
                        pdate.formatPersian = this.persianDigit;
                        return pdate.format(self.format);
                    },
                    onSelect: function (unix) {
                        // Update the hidden input with the selected Unix timestamp (in seconds)
                        $(".form-game__time .registrationDeadlineAlt").val(Math.floor(unix / 1000));
                    },
                    calendarType: 'gregorian',
                    toolbox: {
                        calendarSwitch: {
                            enabled: true
                        }
                    },
                    navigator:{
                        scroll:{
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
            $('.pwt-btn-calendar')[pickerCount].click();
            picker2.setDate(parseInt($('.form-game__time .registrationDeadlineAlt').val()) *1000 );


            if ($('#input-province').val() !== "") {
                getCities(true);
            }
            if($('input[name=is_presence]').is(':checked')){
                if($("input[name='is_presence']:checked").val()==1){
                    $('.address_containerss').show(200);
                }else{
                    $('.address_containerss').hide(200);

                }
            }
            $('input[name=is_presence]').on('change', function () {
                $('.address_containerss').toggle(200, function () {
                    map.map.invalidateSize();
                });
            });
            if($('input[name=hasRetryChances]').is(':checked')){
                if($("input[name='hasRetryChances']:checked").val()==1){
                    $('.chances_container').show(200);
                }else{
                    $('.chances_container').hide(200);

                }
            }

            if ($('input[name=hasRetryChances]').is(':checked')) {
                $('.chances_container').show(200);
            }


            $('input[name=hasRetryChances]').on('change', function () {
                $('.chances_container').toggle(200);
            });

            //initialize map
            const latitude = $('input[name=latitude]').val();
            const longitude = $('input[name=longitude]').val();
            var map = new Mapp({
                element: '#map',
                presets: {
                    latlng: {
                        lat: (latitude?latitude:32),
                        lng: (longitude?longitude:52)
                    },
                    zoom: (latitude && longitude?10:5)
                },
                apiKey: '{{config('app.map_api_key')}}'
            });

            //set old marker
            if(latitude && longitude){
                map.addMarker({
                    name: 'advanced-marker',
                    latlng: {
                        lat: latitude,
                        lng: longitude
                    },
                    icon: map.icons.red,
                    popup: false
                });
            }
            const $el = $('.tab-title__item[data-tab="settings"][data-parent="edit"]');

            function moveMapToLocation(locationName,type,province = null) {
                var data = type ==='city' ? JSON.stringify({ text: locationName, $select:type, $filter: `province eq ${province}`}) : JSON.stringify({ text: locationName, $select:type});
                $.ajax({
                    url: 'https://map.ir/search/v2/',
                    method: 'POST',
                    data: data,
                    beforeSend: function (request) {
                        request.setRequestHeader('x-api-key', '{{config("app.map_api_key")}}');
                        request.setRequestHeader('content-type', 'application/json');
                    },
                    success: function (data) {
                        if (data.value && data.value.length > 0) {
                            let lat = data.value[0].geom.coordinates[1];
                            let lng = data.value[0].geom.coordinates[0];
                            map.map.flyTo([lat, lng], 12); // حرکت نرم به سمت مکان
                        }
                    },
                    error: function (err) {
                        console.error('خطا در جستجو:', err);
                    }
                });
            }
            // وقتی استان انتخاب شد
            $('#input-province').on('change', function () {
                let provinceName = $("#input-province option:selected").text();
                moveMapToLocation(provinceName,'province');
            });

            // وقتی شهر انتخاب شد
            $('#input-city').on('change', function () {
                let cityName = $("#input-city option:selected").text();
                moveMapToLocation(cityName,'city',$("#input-province option:selected").text());
            });
            // 1️⃣ When clicked
            $(document).on('click', $el,function (){
                map.map.invalidateSize();
            });
            map.addLayers();
            //add marker to map
            map.map.on('click', function(e){
                map.addMarker({
                    name: 'advanced-marker',
                    latlng: {
                        lat: e.latlng.lat,
                        lng: e.latlng.lng
                    },
                    icon: map.icons.red,
                    popup: false
                });
                $('input[name=latitude]').val(e.latlng.lat);
                $('input[name=longitude]').val(e.latlng.lng);
            });
            {{--//search object--}}
            {{--const search = {--}}
            {{--params: {--}}
            {{--text: null--}}
            {{--},--}}
            {{--search: function(options, calback) {--}}
            {{--if (options.text === null || options.text === '') {--}}
            {{--return null;--}}
            {{--}--}}
            {{--//prepare data--}}
            {{--const data = {};--}}
            {{--for (let key in options) {--}}
            {{--if (options[key] !== null && options[key] !== '') {--}}
            {{--data[key] = options[key];--}}
            {{--}--}}
            {{--}--}}
            {{--calback(null); ///show results--}}
            {{--$.ajax({--}}
            {{--url: `https://map.ir/search/v2/`,--}}
            {{--data: JSON.stringify(data),--}}
            {{--method: 'POST',--}}
            {{--beforeSend: function(request) {--}}
            {{--request.setRequestHeader('x-api-key', '{{config('app.map_api_key')}}');--}}
            {{--request.setRequestHeader('content-type', 'application/json');--}}
            {{--},--}}
            {{--success: function(data, status) {--}}
            {{--calback(data); ///show results--}}
            {{--},--}}
            {{--error: function(error) {--}}
            {{--calback({ 'odata.count': 0, value: [] }); /// show results--}}
            {{--}--}}
            {{--});--}}
            {{--},--}}
            {{--setParams: function(key, value, onUpdate, calback) {--}}
            {{--this.params[key] = value;--}}
            {{--if (onUpdate) {--}}
            {{--this.search(this.params, calback);--}}
            {{--}--}}
            {{--}--}}
            {{--};--}}
            {{--function showResults(results) {--}}
            {{--if (results === null) {--}}
            {{--$('.search-results').text('در حال جستجو...');--}}
            {{--$('.search-results').show();--}}
            {{--} else {--}}
            {{--let count = results['odata.count'];--}}
            {{--if (count > 0) {--}}
            {{--let html = '';--}}
            {{--results['value'].forEach(function(item, index) {--}}
            {{--html += `<div data-title="${item.title}" data-address="${--}}
            {{--item.address--}}
            {{--}" data-lat="${item.geom.coordinates[1]}" data-lon="${--}}
            {{--item.geom.coordinates[0]--}}
            {{--}" class="search-result-item">`;--}}
            {{--html += `<p class="search-result-item-title"><img src="https://map.ir/css/images/marker-default-white.svg"/>${--}}
            {{--item.title--}}
            {{--}</p>`;--}}
            {{--html += `<p class="search-result-item-address">${item.address}</p>`;--}}
            {{--html += `</div>`;--}}
            {{--});--}}

            {{--//show results--}}
            {{--$('.search-results').html(html);--}}
            {{--$('.search-result-item').on('click', function(e) {--}}
            {{--let lat = e.currentTarget.getAttribute('data-lat');--}}
            {{--let lng = e.currentTarget.getAttribute('data-lon');--}}
            {{--map.addMarker({--}}
            {{--name: 'basic-marker',--}}
            {{--latlng: {--}}
            {{--lat,--}}
            {{--lng--}}
            {{--},--}}
            {{--icon: map.icons.blue,--}}
            {{--popup: false--}}
            {{--});--}}
            {{--map.map.setView({lat,lng},16);--}}
            {{--});--}}
            {{--$('.search-results').show();--}}
            {{--} else {--}}
            {{--$('.clear-seach').show();--}}
            {{--$('.search-results').html('<p>نتیجه ای یافت نشد</p>');--}}
            {{--}--}}
            {{--}--}}
            {{--}--}}
            {{--//text change event handling--}}
            {{--$('#input-address').on('keyup paste', function(e) {--}}
            {{--let text = $('#input-address').val();--}}
            {{--if($('#input-province').val() !== ''){--}}
            {{--text = $('#input-province').text() + ' ' + text;--}}
            {{--}--}}
            {{--if (text.length > 1) {--}}
            {{--search.setParams('text', text, true, showResults);--}}
            {{--}--}}
            {{--});--}}
        });

        let provinceElement = $('select[name=province]');
        let cityElement = $('select[name=city]');

        function getCities(init = false) {
            $.ajax({
                url: `{{route('api.cities')}}`,
                type: "GET",
                data: {
                    'province_id': provinceElement.val()
                },
                success: function (response) {
                    cityElement[0].selectize.setValue("");
                    cityElement[0].selectize.clearOptions();
                    if (response.ok) {
                        response.cities.forEach(function (city) {
                            cityElement[0].selectize.addOption({value: city.id, text: city.name});
                        });
                    }
                    if(init){
                        cityElement[0].selectize.setValue(cityElement.attr('data-selected'));
                    }
                },
                error: function (xhr) {
                    showError(xhr.status);
                }
            });
        }


        if(!myDropzone){

            // Gallery / Dropzone //
            Dropzone.autoDiscover = false;
            var myDropzone = new Dropzone("div#dropzone", {
                paramName: "file",
                acceptedFiles: `{{implode(',.',config('app.media.competitions.validMimes'))}}`,
                maxFilesize: {{(int)config('app.media.competitions.maxFileSize') / 1024}},
                url: `{{route('dashboard.competitions.action',[$competition->id,'action' => 'upload-media'])}}`,
                uploadMultiple: true,
                init: loadGallery,
                parallelUploads: 1,
                addRemoveLinks: true,
                sending: function (file, xhr, formData) {
                    {!! !$competition->canUpload()?'this.removeFile(file);':'formData.append("_token", token);' !!}
                },
                success: function (file, response) {
                    $(file.previewElement).attr('data-id', response.result.id);
                    $(file.previewElement).attr('data-name', response.result.name);
                    $(file.previewElement).attr('data-alt', response.result.description);
                    $(file.previewElement).attr('data-size', response.result.size);
                    $(file.previewElement).attr('data-type', response.result.type);
                    $(file.previewElement).attr('data-url', JSON.stringify(response.result.url));
                },
                removedfile: function (file) {
                    let media_id = $(file.previewElement).attr('data-id');
                    if (typeof media_id !== 'undefined'){
                        $.ajax({
                            url: `{{route('dashboard.competitions.action',[$competition->id,'action' => 'remove-media'])}}`,
                            type: "POST",
                            data: {
                                _token: token,
                                id: $(file.previewElement).attr('data-id'),
                            },
                            beforeSend: function () {
                                showLoader();
                            },
                            success: function (response) {
                                if (response.ok) {
                                    let _ref;
                                    return (_ref = file.previewElement) != null ? _ref.parentNode.removeChild(file.previewElement) : void 0;
                                } else {
                                    showDashToast('error', response.msg);
                                }
                            },
                            error: function (xhr) {
                                showError(xhr.status);
                            },
                            complete: function () {
                                closeLoader();
                            }
                        });
                    } else {
                        let _ref;
                        return (_ref = file.previewElement) != null ? _ref.parentNode.removeChild(file.previewElement) : void 0;
                    }
                },
                dictDefaultMessage: "فایل خود را اینجا رها کنید و یا برای انتخاب کلیک کنید",
                dictRemoveFile: "حذف فایل",
                dictFallbackMessage: "مرورگر شما از قابلیت Drag and Drop پشتیبانی نمیکند",
                dictFileTooBig: "حجم فایل شما بیشتر از حد مجاز است",
                dictInvalidFileType: "فایل وارد شده معتبر نمیباشد",
                dictResponseError: "خطایی از سمت سرور دریافت شد",
                dictCancelUpload: "لغو آپلود",
                dictCancelUploadConfirmation: "آیا شما از لغو آپلود اطمینان دارید ؟",
                dictMaxFilesExceeded: "شما حداکثر تعداد فایل برای آپلود را استفاده نموده اید"
            });

            myDropzone.on('error', function (file, response) {
                $(file.previewElement).find('.dz-error-message span').text(response.msg);
            });

            function loadGallery() {
                let gallery = JSON.parse($('input#gallery-data').val());
                let myDropzone = this;
                $.each(gallery, function (key, media) {
                    let mockFile = {name: media.name, size: media.size};
                    myDropzone.files[key] = media.name;
                    myDropzone.options.addedfile.call(myDropzone, mockFile);
                    myDropzone.options.thumbnail.call(myDropzone, mockFile, media.url.dropzone);
                    $(mockFile.previewElement).addClass('dz-success');
                    $(mockFile.previewElement).addClass('dz-complete');
                    if (media.asThumbnail) {
                        $(mockFile.previewElement).addClass('asThumbnail');
                    }
                    if (media.asBanner) {
                        $(mockFile.previewElement).addClass('asBanner');
                    }
                    $(mockFile.previewElement).attr('data-id', media.id);
                    $(mockFile.previewElement).attr('data-alt', media.description);
                    $(mockFile.previewElement).attr('data-name', media.name);
                    $(mockFile.previewElement).attr('data-size', media.size);
                    $(mockFile.previewElement).attr('data-type', media.type);
                    $(mockFile.previewElement).attr('data-url', JSON.stringify(media.url));
                });
            }

        }

        $(document).on('click', '.dz-preview[data-type=png],.dz-preview[data-type=jpg],.dz-preview[data-type=jpeg]', function () {
            const media = $(this);
            let popup = '#set-media-info';
            const url = JSON.parse(media.attr('data-url'));
            if (typeof url.original === 'undefined') {
                url.original = url[Object.keys(url)[0]];
            }
            const html = `
     <div class="popup">
                <div class="content box-div">
                    <div class="box-div__header">
                        <h2>مشخصات رسانه</h2>
                        <i class="icon-close"></i>
                    </div>
                    <div class="box-div__form">
                        <form onsubmit="ajaxForm(this)" data-action="media-info" action="{{route('dashboard.competitions.action',$competition->id)}}" method="POST">
                            <input type="hidden" name="id" value="${media.attr('data-id')}">
                            <label>
                                تصویر اصلی
                                <div style="display:flex;justify-content:center;"><img src="${url.original}"></div>
                            </label>
                            <label>
                                متن جایگزین
                                <input type="text" placeholder="متن تصویر را بنویسید" name="alt" value="${typeof media.attr('data-alt') == 'undefined' ? '' : media.attr('data-alt')}">
                            </label>
                            <label class="checkbox">
                                <input name="asThumbnail" id="asThumbnail" value="1" type="checkbox" ${media.hasClass('asThumbnail') ? 'checked' : ''}>
                                گزینش به عنوان تصویر شاخص
                            </label>
                            <label class="checkbox">
                                <input name="asBanner" id="asBanner" value="1" type="checkbox" ${media.hasClass('asBanner') ? 'checked' : ''}>
                                گزینش به عنوان بنر مسابقه
                            </label>
                            <div class="actions">
                                <button class="success" type="submit">ذخیره</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            `;
            $(popup).html(html);
            showPopup(popup);
        });
        /* End dropzone */

        $(document).on('click', '.switch-step', function () {
            const step_id = $(this).data('step-id');
            $(`.step`).hide(200);
            $(`[data-step-section=${step_id}]`).show(200);
        });

        //Set Match Time
        $(document).on('click', '.set-time', function () {
            const match = $(this).parents('.match-item');
            const id = match.data('id');
            const start_at = match.data('start');


            const action =  id=="set-time-grouping" ? "set-time"  :   "set-match-time"  ;


            let popup = '#set-time';
            const html = `
            <div class="popup">
                <div class="content box-div">
                    <div class="box-div__header">
                        <h2>تعیین زمان برگذاری مسابقه</h2>
                        <i class="icon-close"></i>
                    </div>
                    <div class="box-div__form">
                        <form onsubmit="ajaxForm(this)" data-action="${action}" action="{{route('dashboard.competitions.action',$competition->id)}}" method="POST">
                            <label>
                                شناسه مسابقه
                                <code>${id}</code>
                                <input type="hidden" name="match_id" value="${id}">
                            </label>
                            <label>
                                زمان شروع مسابقه
                                <input class="pickedTime" type="hidden" name="start_at" value="${start_at}">
                                <div id="timePicker"></div>
                            </label>
                            <div class="actions">
                                <button class="success" type="submit">تنظیم زمان</button>
                            </div>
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

        // Set Restrict Reasons
        $(document).on('click','.restriction',function (){

            const action = $(this).attr('data-action');
            if (action === "restrict") {
                const participant_id = $(this).attr('data-player');
                const popup = '#restrict-reason';
                const html = `
                <div class="popup">
                    <div class="content box-div">
                        <div class="box-div__header">
                            <h2>دلیل محرومیت را وارد کنید</h2>
                            <i class="icon-close"></i>
                        </div>
                        <div class="box-div__form">
                            <form onsubmit="ajaxForm(this)" data-action="restrict" action="{{route('dashboard.competitions.action',$competition->id)}}" method="POST">
                                <input type="hidden" name="player" value="${participant_id}">

                                <div >
                                   <label for="c2">محرومیت زمانی  </label>
                                      <input name="isPeriod" value="1" id="c2" checked type="radio">
                                    <label >
                                           <input  type="text" class="deprivaion" placeholder="تا تاریخ">
                                           <input  name="restrictTo" type="hidden" class="" placeholder="تا تاریخ">
                                     </label>
                                </div>
                                <div >
                                       <input name="isPeriod" value="0" id="c2"  type="radio">
                                       <label for="c2">
                                       محرومیت دائم برای همه مسابقات من</label>
                                </div>

                                <label>
                                    دلیل محرومیت
                                    <textarea name="reason" placeholder="..."></textarea>
                                </label>
                                <div class="actions">
                                    <button class="success" type="submit">محروم کردن</button>
                                </div>
                            </form>
                        </div>
                    </div>`;
                $(popup).html(html);
                showPopup(popup);
                $(".deprivaion").pDatepicker({
                    "format": "HH:mm YYYY/MM/DD",
                    formatter: function (unix) {
                        $('input[name=restrictTo]').val(parseInt(parseInt(unix) / 1000));
                        let self = this;
                        let pdate = new persianDate(unix);
                        pdate.formatPersian = this.persianDigit;
                        return pdate.format(self.format);
                    },
                    initialValue: false,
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
                        enabled: false,
                        meridian: {
                            enabled: false
                        },
                        second: {
                            enabled: false
                        }
                    }
                });

                /*     $(".deprivaion").persianDatepicker({
                         observer: true,
                         calendarType: 'gregorian',
                         format: "YYYY/MM/DD",
                         autoClose: true,
                         toolbox: {
                             calendarSwitch: {
                                 enabled: false
                             }
                         },
                         navigator: {
                             scroll: {
                                 enabled: false
                             }
                         },
                         setDate: null // تنظیم پیش‌فرض به خالی بودن
                     });*/

                $('input[name=isPeriod]').on('change', function () {
                    $('.deprivaion').toggle(200);
                });




            }else {
                actions(this);
            }
        });

        // Set Match Result
        $(document).on('click', '.add-new-match', function () {
            const match = $(this).parents('.match-item');
            const id = match.data('id');
            let result = []
            if (match.length>0) {
                result = JSON.parse(match.attr('data-result'));
            }

            let step = $(this).prevAll('.step-title').first().data('step');
            if(step ===undefined){
                step = $(this).parent().data('step');

            }
            console.log(step)

            let popup = '#set-result';
            const html = `
<div class="popup">
    <div class="content box-div">
        <div class="box-div__header">
            <h2>تعیین نتیجه مسابقه</h2>
            <i class="icon-close"></i>
        </div>

        <div class="box-div__form">
            <form onsubmit="ajaxForm(this)" data-action="set-result" action="#" method="POST" style="flex-direction: row; flex-wrap:wrap">
                <input type="hidden" name="step" value="${step}">
                <input type="hidden" name="competition_id" value="{{$competition->id}}">

                <input type="hidden" name="match_id" value="${result.id}">

                <label class="col-lg-11 ml-2">
                    اطلاعات میزبان
                    <input type="text" name="host_name" placeholder="نام میزبان" value="${result?.host_name ?  result.host_name : ''}">
                    <input class="host_score" type="number" name="host_score" placeholder="امتیاز میزبان" value="${result?.id ?  result.host_score : ''}">
                </label>

                <label class="col-lg-11">
                    اطلاعات میهمان
                    <input type="text" name="guest_name" placeholder="نام میهمان" value="${result?.guest_name ?  result.guest_name : ''}">
                    <input class="guest_score" type="number" name="guest_score" placeholder="امتیاز میهمان" value="${result?.id ?  result.guest_score : ''}">
                </label>

                <label class="col-lg-24">
                    برنده مسابقه

                    <div class="choose-winner">
                        <input name="winner" id="host" value="host" type="radio" ${result.winner === result.host_name ? 'checked' : ''}/>
                        <label for="host">میزبان</label>

                        <input name="winner" id="tie" value="tie" type="radio" ${result.winner === 'tie' ? 'checked' : ''}/>
                        <label for="tie">مساوی</label>

                        <input name="winner" id="guest" value="guest" type="radio" ${result.winner === result.guest_name ? 'checked' : ''}/>
                        <label for="guest">میهمان</label>
                    </div>
                </label>


                <div class="actions mx-auto">
                    <button class="success" type="submit">ثبت نتیجه</button>
                </div>

            </form>
        </div>

    </div>
</div>
    `;
            $(popup).html(html);
            showPopup(popup);

        });

        $(document).on('click', '.set-result', function () {
            const match = $(this).parents('.match-item');
            const id = match.data('id');
            const result = JSON.parse(match.attr('data-result'));
            let haveBye = !(result.host.exists) || !(result.guest.exists);

            // iS League

            let canChangeResult = `   <label class="checkbox ended">
                                 کاربر گرامی در ثبت نتیجه دقت کنید. زیرا در صورت فعال کردن گزینه مسابقه به پایان رسید، امکان تغییر در نتیجه وجود ندارد.
                        </label>`

            let popup = '#set-result';
            const html = `
            <div class="popup">
                <div class="content box-div">
                    <div class="box-div__header">
                        <h2>تعیین نتیجه مسابقه</h2>
                        <i class="icon-close"></i>
                    </div>
                    <div class="box-div__form">
                        <form onsubmit="ajaxForm(this)" data-action="set-result" action="{{route('dashboard.competitions.action',$competition->id)}}" method="POST">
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
                                <input name="is_end" value="1" ${(result.status.code === 5 || haveBye) ? 'checked' : ''} type="checkbox">
                                مسابقه به پایان رسید
                            </label>

                            ${canChangeResult}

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

        // Number Input Validation
        $(document).on('input', '.set-score input', function () {
            const value = $(this).val();
            if (!/^[\-]?\d*\.?\d*$/.test(value)) {
                $(this).val(value.slice(0, -1)); // حذف آخرین کاراکتر نامعتبر
            }
        });

        // Auto-check winner
        $(document).on('input', '.set-score input', function () {
            updateWinner();
        });

        function updateWinner() {
            let hostScore = parseInt($('.set-score input.host_score').val()) || 0;
            let guestScore = parseInt($('.set-score input.guest_score').val()) || 0;

            if (hostScore > guestScore) {
                $('.choose-winner input#host').prop('checked', true);
            } else if (hostScore < guestScore) {
                $('.choose-winner input#guest').prop('checked', true);
            } else {
                $('.choose-winner input#tie').prop('checked', true); // در صورت تساوی
            }
        }

        // Auto-check winner on scroll (mousewheel)


        const slugInput = `#form-match__address`;
        const availableMessage = `.slug-available`;

        $(document).on('keyup', slugInput, function () {
            $(availableMessage).html('<span class="form-match__address-icon icon-reload2"></span><span class="form-match__address-message">در حال بررسی ...</span>');
            clearTimeout(typingTimer);
            typingTimer = setTimeout(function () {
                if ($(slugInput).val() !== '') {
                    $.ajax({
                        url: `{{route('dashboard.competitions.ajaxForm')}}`,
                        type: "GET",
                        data: {
                            action: 'check_slug',
                            slug: $(slugInput).val(),
                        },
                        success: function (response) {
                            $(slugInput).val(response.slug);
                            if (response.ok) {
                                $(availableMessage).html('<span class="form-match__address-icon icon-check"></span><span class="form-match__address-message">تبریک ، آدرس باز است.</span>');
                            } else if (response.slug !== $(slugInput).attr('data-value')) {
                                $(availableMessage).html('<span class="form-match__address-icon  icon-alert-tiangle"></span><span class="form-match__address-message">آدرس تکراری است.</span>');
                            } else {
                                $(availableMessage).html('');
                            }
                        }
                    });
                } else {
                    $(availableMessage).html('');
                }
            }, doneTypingInterval);
        }).on('keydown', slugInput, function () {
            clearTimeout(typingTimer);
        });

        // Set Callback & Confirm Alert for action ajax buttons & forms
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
            "cancel-invite": {
                icon: 'info',
                title: 'آیا از لغو این دعوتنامه اطمینان دارید ؟'
            }
        };
        const callbacks = {
            start: (elem,data,response) => {
                if (response.ok) {
                    setTimeout(() => {
                        location = "#manage";
                        location.reload(true);
                    }, 1000);
                }
            },
            cancel: (elem,data,response) => {
                if (response.ok) {
                    setTimeout(() => {
                        location = "#settings";
                        location.reload(true);
                    }, 1000);
                }
            },
            "new-step": (elem, data, response) => {
                if (response.ok) {
                    setTimeout(() => {
                        location = "#matches";
                        location.reload(true);
                    }, 1000);
                }
            },
            "add-match": (elem, data, response) => {
                if (response.ok) {
                    setTimeout(() => {
                        location = "#matches";
                        location.reload(true);
                    }, 1000);
                }
            },
            // "set-match-time": (elem,data,response) => {
            //     if (response.ok) {
            //         setTimeout(() => {
            //             location = "#matches";
            //             if(response.isLeague){
            //                 location = "#matches?id="+response.isLeague;
            //             }
            //             location.reload(true);
            //         }, 1000);
            //     }
            // },
            "shuffle": (elem, data, response) => {
                if (response.ok) {
                    setTimeout(() => {
                        location = "#matches";
                        location.reload(true);
                    }, 1000);
                }
            },
            "drawLeague": (elem, data, response) => {
                if (response.ok) {
                    setTimeout(() => {
                        location = "#matches";
                        location.reload(true);
                    }, 1000);
                }
            },
            "showMatches": (elem, data, response) => {
                if (response.ok) {

                    $("#showMatch").html(response.html)

                }
            },
                "set-result": (elem, data, response) => {
                    if (response.ok) {
                        // Close standard popups and SweetAlerts
                        // if (typeof Swal !== 'undefined') Swal.close();

                        // Close your custom popup UI
                        if (typeof closePopup === 'function') {
                            closePopup('#set-result');
                        } else {
                            $('.popup').remove(); // Or however you currently close your popup
                        }

                        // The backend is sending match_id inside data
                        let matchId = response.data.match_id;
                        let matchContainer = $(`#match-row-${matchId}`).length ? $(`#match-row-${matchId}`) : $(`.match-item[data-id=${matchId}]`);

                        if (matchContainer.length) {
                            // 1. Update the UI scores dynamically
                            matchContainer.find('.host-score-display').text(data.get('host_score'));
                            matchContainer.find('.guest-score-display').text(data.get('guest_score'));

                            // 2. Store the fresh result object back into the DOM so the popup has the latest info if opened again
                            matchContainer.attr('data-result', JSON.stringify(response.data.result));

                            // 3. Handle the status (since statusText is a number from the backend)
                            let statusCode = response.data.statusText;
                            let statusLabel = response.data.is_end ?   'پایان یافته' +"("+ response.data.winner +")" :'در انتظار برگزاری'; // Map status number/state to string

                            matchContainer.find('.match-status').text(statusLabel);
                            matchContainer.attr('data-status-code', statusCode);

                            // 4. Handle end-of-match state
                            if (response.data.is_end) {
                                matchContainer.addClass('ended-match ended');
                                matchContainer.find('.match-action-result').html('<span class="text-muted">نتیجه ثبت شد</span>');

                                // Logic from your old code to toggle step/shuffle buttons based on remaining matches
                                if ($(`.match-item:not(.ended):not(:first-child)`).length) {
                                    $(`button[data-action=new-step]`).prop('disabled', true);
                                    $(`button[data-action=shuffle]`).prop('disabled', false);
                                } else {
                                    $(`button[data-action=new-step]`).prop('disabled', false);
                                    $(`button[data-action=shuffle]`).prop('disabled', true);
                                }
                            } else {
                                matchContainer.removeClass('ended-match ended');
                            }
                        }
                    }
                },
            makeGroups: (elem, data, response) => {
                if (response.ok) {
                    setTimeout(() => {
                        location = "#matches";
                        location.reload(true);
                    }, 1000);
                }
            },
            restrict: (elem, data, response) => {
                if (response.ok) {
                    const player = $(elem).find('input[name=player]').val();
                    const restrictButton = $(`.restriction[data-player=${player}]`);
                    closePopup("#restrict-reason");
                    restrictButton.text("لغو محرومیت");
                    restrictButton.attr('data-action', 'unrestrict');
                }
            },
            unrestrict: (elem, data, response) => {
                if (response.ok){
                    $(elem).text("محرومیت");
                    $(elem).attr('data-action', 'restrict');
                }
            },
            "cancel-invite": (elem, data, response) => {
                if (response.ok) {
                    $(elem).parents('.invite-item').hide(200);
                }
            },
            "set-match-time": (elem, data, response) => {
                if (response.ok) {
                    // Close standard popups and SweetAlerts
                    // if (typeof Swal !== 'undefined') Swal.close();

                    // Close the custom popup UI
                    if (typeof closePopup === 'function') {
                        closePopup();
                    } else {
                        $('.popup').remove(); // Fallback to remove the popup
                    }

                    // Get the match ID from the submitted form data
                    let matchId = data.get('match_id');
                    let matchContainer = $(`#match-row-${matchId}`).length ? $(`#match-row-${matchId}`) : $(`.match-item[data-id=${matchId}]`);

                    if (matchContainer.length) {
                        // 1. Update the hidden data attribute so the popup knows the new time if clicked again
                        matchContainer.attr('data-start', data.get('start_at'));

                        // 2. Update the visual time text in the row
                        // (Assuming your backend returns a formatted time string in response.time)
                        if (response.time) {
                            matchContainer.find('.match-time').text(response.time);
                        } else {
                            // Fallback visual update just in case backend doesn't return a formatted string
                            matchContainer.find('.match-time').text('زمان تنظیم شد');
                        }
                    }
                }
            },
            "invite": (elem, data, response) => {
                $(elem)[0].reset();
            },
            // "set-result": (elem, data, response) => {
            //     setTimeout(() => {
            //         location = "#matches";
            //         if(response.isLeague){
            //             location = "#matches?id="+response.isLeague;
            //         }
            //         location.reload(true);
            //         let match = $(`.match-item[data-id=${data.get('match_id')}]`);
            //         match.attr('data-start', data.get('start_at'));
            //         match.find('.match-time').text(response.time);
            //
            //     }, 1000);

                // if (response.ok) {
                //     let match = $(`.match-item[data-id=${data.get('match_id')}]`);
                //     match.attr('data-result', JSON.stringify(response.result));
                //     match.find('.match-status').html(response.result.status.message);
                //     if (response.result.status.code === 5) {
                //         match.addClass('ended');
                //     } else {
                //         match.removeClass('ended');
                //     }
                // }
                // if($(`.match-item:not(.ended):not(:first-child)`).length){
                //     $(`button[data-action=new-step]`).prop('disabled',true);
                //     $(`button[data-action=shuffle]`).prop('disabled',false);
                // }else {
                //     $(`button[data-action=new-step]`).prop('disabled',false);
                //     $(`button[data-action=shuffle]`).prop('disabled',true);
                // }
            // },
            "media-info": (elem, data, response) => {
                let media = $(`.dz-preview[data-id=${response.result.id}]`);
                media.attr('data-alt', response.result.description);
                if (response.result.asThumbnail) {
                    $(`.dz-preview.asThumbnail`).removeClass('asThumbnail');
                    media.addClass('asThumbnail');
                } else {
                    media.removeClass('asThumbnail');
                }
                if (response.result.asBanner) {
                    $(`.dz-preview.asBanner`).removeClass('asBanner');
                    media.addClass('asBanner');
                } else {
                    media.removeClass('asBanner');
                }
            }
        }

        // Action Buttons
        function actions(elem) {
            let action = $(elem).attr('data-action');
            if (action in confirmables) {
                showDashConfirm({
                    title: confirmables[action].title || '',
                    confirmText: 'تایید',
                    cancelText: 'لغو',
                    danger: true,
                }).then((confirmed) => {
                    if (confirmed) {
                        actionRequest(elem);
                    }
                });
            }
            else {
                actionRequest(elem);
            }
        }
        function actionRequest(elem) {
            let data = {
                ...getDataAttributes(elem),
                _token: token
            };



            $.ajax({
                url: `{{route('dashboard.competitions.action',$competition->id)}}`,
                type: "POST",
                data: data,
                beforeSend: function () {
                    showLoader();
                },
                success: function (response) {
                    showDashToast(response.ok ? 'success' : 'error', response.msg);
                    if (data.action in callbacks) {
                        callbacks[data.action](elem, data, response);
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

        // Action Forms
        function ajaxForm(form) {
            event.preventDefault();
            let action = $(form).attr('data-action');
            if (action in confirmables) {
                showDashConfirm({
                    title: confirmables[action].title || '',
                    confirmText: 'تایید',
                    cancelText: 'لغو',
                    danger: true,
                }).then((confirmed) => {
                    if (confirmed) {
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
                    showDashToast(response.ok ? 'success' : 'error', response.msg);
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

        function getDataAttributes(elem, dataAttributes = ['action', 'player','info', 'id', 'start', 'status']) {
            let results = {};
            dataAttributes.forEach(function (attribute) {
                let dataValue = $(elem).attr(`data-${attribute}`);
                if (typeof dataValue !== 'undefined')
                    results[attribute] = $(elem).attr(`data-${attribute}`);
            });
            return results;
        }

        let winnerSlider = new Swiper('.winners-body .swiper',{
            slidesPerView: 1,
            pagination: {
                el: ".swiper-pagination",
                clickable: true,
            },
            breakpoints: {
                992:{
                    slidesPerView: 2,
                },
                1500:{
                    slidesPerView: 3,
                }
            },
        });



        function addChance(){
            const maxChances = $("input[name=hasRetryChances]").data('max');

            let chances = $(`.chances`);
            let chanceCounter = chances.children().length;
            if(chanceCounter + 1 <= maxChances){
                chances.append(`<label>هزینه ${chanceCounter+1} تلاش مجدد
                   <input class="input-text chances-input" name="retryChances[${chanceCounter}]" type="number" step="1000">
               </label>`);
            }else {
                showDashToast('info', `امکان افزودن بیشتر از ${maxChances} آیتم وجود ندارد`);
            }
        }
        function num2str(num){
            const strings = ['صفرم','اول','دوم','سوم','چهارم','پنجم','ششم','هفتم','هشتم','نهم','دهم','یازدهم','دوازدهم','سیزدهم','چهاردهم','پانزدهم','شانزدهم','هفدهم','هجدهم','نوزدهم','بیستم'];
            return strings[num];
        }


        if (window.location.hash === "#manage") {
            setTimeout(function () { $('[data-tab="manage"]').trigger("click");}, 100);
        }
        if (window.location.hash.includes("#matches")) {
            setTimeout(function () { $('[data-tab="matches"]').trigger("click");}, 100);

            // اگر شناسه (id) نیز در hash وجود داشته باشد
            var matchId = null;
            var hashParts = window.location.hash.split("?id=");
            if (hashParts.length > 1) {
                matchId = hashParts[1];
                setTimeout(function () { $('[data-id="'+matchId+'"]').trigger("click");}, 400);
            }
        }
        if (window.location.hash === "#settings") {
            setTimeout(function () { $('[data-tab="settings"]').trigger("click");}, 100);
            map.map.invalidateSize();

        }
        if (window.location.hash === "#announcements") {
            setTimeout(function () { $('[data-tab="announcements"]').trigger("click");}, 100);
        }




        $("#copy-address-button").click(function(e) {
            e.preventDefault();

            // با استفاده از jQuery مقدار متن در المان #form-match__address را گرفته و در متغیر address_text قرار می‌دهیم
            var address_text = $("#form-match__address").val();
            // با استفاده از jQuery مقدار متن در المان span داخل المان .form-match__address-domain را گرفته و به address_domain اضافه می‌کنیم
            var address_domain = $(".form-match__address-domain span").text();
            // ادغام متن دامنه و متن آدرس
            var full_address = address_domain + address_text;

            // ایجاد یک المان textarea برای کپی کردن متن به کلیپ‌بورد
            var temp_textarea = $("<textarea>");
            $("body").append(temp_textarea);
            temp_textarea.val(full_address).select(); // تنظیم متن در textarea و انتخاب متن
            document.execCommand("copy"); // کپی کردن متن انتخابی به کلیپ‌بورد
            temp_textarea.remove(); // حذف المان textarea

            // نمایش پیام کپی موفق
            alert("متن با موفقیت کپی شد: " + full_address);
        });



    </script>



@endsection




