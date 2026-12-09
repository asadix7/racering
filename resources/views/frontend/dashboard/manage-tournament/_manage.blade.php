{{-- Manage tab: stats, winners, participants, invites. Figma 4038:180153 / mobile 5559:256544. --}}
@php
    $allEarned = $competition->allEarned();
    $allPrize  = $competition->allPrizes();
    $stats = [['icon' => 'mgt-notification-circle.svg', 'label' => 'وضعیت مسابقه', 'value' => @$competition->displayStatus()['name']],
              ['icon' => 'mgt-cup.svg', 'label' => 'نوع مسابقه', 'type' => true]];
    if (!$competition->is_fake) {
        $stats[] = ['icon' => 'mgt-user-tag.svg', 'label' => 'ظرفیت کلی', 'value' => $competition->capacity];
        $stats[] = ['icon' => 'mgt-people.svg', 'label' => 'تعداد شرکت کننده ها', 'value' => $competition->filledCapacity()];
        $stats[] = ['icon' => 'mgt-wallet-money.svg', 'label' => 'مبلغ کسب شده', 'value' => $allEarned == 0 ? 'مبلغی کسب نشده' : number_format($allEarned) . ' تومان'];
        $stats[] = ['icon' => 'mgt-wallet-minus.svg', 'label' => 'مبلغ کل جایزه', 'value' => $allPrize == 0 ? 'بدون جایزه' : $allPrize . ' تومان'];
    }
    $rankColors = [1 => '#FFE63D', 2 => '#AFC8CC', 3 => '#FA953A'];
    // Start guidance: what the organizer has to do before the competition can start
    $startNote = null;
    if (!$competition->is_fake && $competition->isNotEnded() && !$competition->isCanceled()) {
        if (!$competition->haveMatches()) {
            $startNote = $competition->isStarted() ? 'started-no-draw' : 'needs-draw';
        } elseif ($competition->isNotStarted()) {
            $startNote = 'wait-or-start';
            // draw is done but the stored status is still "signing up": show the real state
            if ((int) $competition->status === \App\Enums\CompetitionStatus::SIGNING_UP && !$competition->isDraft()) {
                $stats[0]['value'] = 'قرعه‌کشی شده؛ در انتظار شروع';
            }
        }
    }
@endphp

@if($startNote)
    <div class="mgt-alert mgt-startnote" data-mgt-startnote="{{ $startNote }}">
        <img class="mgt-alert__icon" src="{{ $ico('mgt-info-square.svg') }}" alt="" width="24" height="24">
        <p>
            @if($startNote === 'started-no-draw')
                زمان شروع مسابقه رسیده و مسابقه به صورت خودکار شروع شده است، اما هنوز قرعه‌کشی (یا گروه‌بندی) انجام نشده. برای ادامه، ابتدا در تب
                <button type="button" class="mgt-alert__link" data-mgt-tab="matches">قرعه کشی</button>
                قرعه‌کشی را انجام دهید.
            @elseif($startNote === 'needs-draw')
                این مسابقه برای شروع نیاز به قرعه‌کشی (یا گروه‌بندی) دارد. ابتدا در تب
                <button type="button" class="mgt-alert__link" data-mgt-tab="matches">قرعه کشی</button>
                آن را انجام دهید؛ سپس لطفاً تا زمان شروع مسابقه صبر کنید تا مسابقه خودکار شروع شود، یا با زدن دکمه «شروع مسابقه»، آغاز زودهنگام مسابقه را فعال کنید. این کار غیر قابل بازگشت است.
            @else
                قرعه‌کشی انجام شده است. لطفاً تا زمان شروع مسابقه صبر کنید تا مسابقه خودکار شروع شود، یا با زدن دکمه «شروع مسابقه»، آغاز زودهنگام مسابقه را فعال کنید. این کار غیر قابل بازگشت است.
            @endif
        </p>
    </div>
@endif

<div class="mgt-stats">
    @foreach($stats as $stat)
        <div class="mgt-stat">
            <span class="mgt-stat__icon"><img src="{{ $ico($stat['icon']) }}" alt="" width="24" height="24"></span>
            <div class="mgt-stat__text">
                <p class="mgt-stat__label">{{ $stat['label'] }}</p>
                @if(!empty($stat['type']))
                    <div class="mgt-stat__types">
                        <span class="mgt-stat__type">
                            <span class="dl-ico" style="--s:20px;--ico:url('{{ $ico('mgt-document.svg') }}')"></span>
                            {{ $competition->type()->get('name') }}
                        </span>
                        <span class="mgt-stat__type">
                            <span class="dl-ico" style="--s:20px;--ico:url('{{ $ico('mgt-wifi.svg') }}')"></span>
                            {{ $competition->is_online ? 'آنلاین' : 'حضوری' }}
                        </span>
                    </div>
                @else
                    <p class="mgt-stat__value">{{ $stat['value'] }}</p>
                @endif
            </div>
        </div>
    @endforeach
</div>

@if($competition->isEnd())
    @php $medals = $competition->medals()->with('participant.participant')->whereIn('type', ['winner'])->get()->sortBy(fn ($m) => $m->participant->placement); @endphp
    @if($medals->count())
        <section class="mgt-box mgt-winners">
            <img class="mgt-winners__bg" src="{{ asset('assets/img/bg/mgt-winners-bg.png') }}" alt="" aria-hidden="true">
            <div class="mgt-box__head"><h2 class="mgt-box__title">برنده ها</h2></div>
            <div class="mgt-winners__grid">
                @foreach($medals as $medal)
                    @include('frontend.dashboard.manage-tournament._winner')
                @endforeach
            </div>
        </section>
    @endif
@endif

@unless($competition->is_fake)
    @include('frontend.dashboard.manage-tournament._admins')

    @if($competition->isNotEnded() && !$competition->isCanceled() && $competition->canManage('postpone'))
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
                            <input type="text" class="startAt" placeholder="{{ verta($competition->start_at)->format('H:i Y/n/j') }}">
                            <input type="hidden" class="startAtAlt" name="start_at" value="{{ old('start_at', $competition->timestamp()) }}">
                        </label>
                        <div class="mgt-alert mgt-alert--info">
                            <p>
                                - زمان جدید باید حداقل ۱ ساعت از زمان فعلی فاصله داشته باشد.<br>
                                - شما فقط می توانید 3 بار تعویق انجام دهید و این تعویق ها به صورت افزایشی شامل کسر کارمزد از مبلغ بلوکه شده است.<br>
                                - تا الان {{ $competition->start_at_update_count }} بار درخواست تعویق داده‌اید.<br>
                                - در صورت نیاز به توضیحات بیشتر، از طریق تیکت اطلاع دهید.
                            </p>
                        </div>
                        <div class="actions">
                            <button id="postpone" class="success" type="button">ثبت زمان جدید</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
    <section class="mgt-box mgt-players">
        <div class="mgt-box__head">
            <h2 class="mgt-box__title">شرکت کنندگان</h2>
            @if($competition->canManage('invite'))
                <button type="button" class="mgt-text-btn popup-button add-participant" data-show="#add-participant">
                    افزودن
                    <span class="dl-ico" style="--s:16px;--ico:url('{{ $ico('mgt-add.svg') }}')"></span>
                </button>
            @endif
        </div>
        @if(count($participants) > 0)
            <div class="mgt-table" data-mgt-paged="10">
                <div class="mgt-table__head">
                    <span class="mgt-col--rank">رتبه</span>
                    <span class="mgt-col--name">نام بازیکن/تیم</span>
                    <span class="mgt-col--status">وضعیت</span>
                    <span class="mgt-col--score">امتیاز کلی</span>
                    <span class="mgt-col--actions">عملیات</span>
                </div>
                <div class="mgt-table__body">
                    @foreach($participants as $participant)
                        @php $p = $participant->participant; @endphp
                        <div class="mgt-table__row player-item" data-id="{{ $participant->id }}">
                            <span class="mgt-col--rank" style="{{ isset($rankColors[$loop->iteration]) ? 'color:' . $rankColors[$loop->iteration] : '' }}">{{ $loop->iteration }}</span>
                            <div class="mgt-col--name mgt-player">
                                <img class="mgt-player__avatar" src="{{ $participant->isRegistered() ? $p->avatar('xs') : asset('assets/img/default.jpg') }}" alt="" onerror="this.src='/assets/img/default.jpg'">
                                <div class="mgt-player__text">
                                    @if($participant->isRegistered())
                                        <a class="mgt-player__name" href="{{ $p->url() }}">{{ $participant->displayName() }}</a>
                                        <span class="mgt-player__user" dir="ltr">{{ '@' . $p->username }}</span>
                                    @else
                                        <span class="mgt-player__name">{{ $participant->displayName() }}</span>
                                    @endif
                                </div>
                            </div>
                            <span class="mgt-col--status">{{ $participant->status() }}</span>
                            <div class="mgt-col--score">
                                <span class="mgt-score">
                                    <img src="{{ $ico('mgt-medal-gold.svg') }}" alt="" width="17" height="17">
                                    {{ $participant->score() }}
                                </span>
                            </div>
                            <div class="mgt-col--actions">
                                @if(!$competition->canManage('ban'))
                                @elseif($participant->isBan())
                                    <button class="mgt-text-btn restriction" type="button" data-player="{{ $participant->id }}" data-action="unrestrict" {{ $competition->isEnd() ? 'disabled' : '' }}>
                                        لغو محرومیت
                                        <span class="dl-ico" style="--s:16px;--ico:url('{{ $ico('mgt-minus-circle.svg') }}')"></span>
                                    </button>
                                @else
                                    <button class="mgt-text-btn mgt-text-btn--danger restriction" type="button" data-player="{{ $participant->id }}" data-action="restrict" {{ $competition->isEnd() ? 'disabled' : '' }}>
                                        محرومیت
                                        <span class="dl-ico" style="--s:16px;--ico:url('{{ $ico('mgt-minus-circle.svg') }}')"></span>
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="dl-pager mgt-pager" data-mgt-pager></div>
            </div>
        @else
            <p class="mgt-empty">شرکت کننده ای وجود ندارد</p>
        @endif
    </section>

    @if(count($invites) > 0)
        <section class="mgt-box mgt-players">
            <div class="mgt-box__head"><h2 class="mgt-box__title">دعوتنامه ها</h2></div>
            <div class="mgt-table">
                <div class="mgt-table__head">
                    <span class="mgt-col--rank">ردیف</span>
                    <span class="mgt-col--name">نام بازیکن/تیم</span>
                    <span class="mgt-col--status">وضعیت</span>
                    <span class="mgt-col--actions">عملیات</span>
                </div>
                <div class="mgt-table__body">
                    @foreach($invites as $invite)
                        <div class="mgt-table__row invite-item" data-id="{{ $invite->id }}">
                            <span class="mgt-col--rank">{{ $loop->iteration }}</span>
                            <span class="mgt-col--name mgt-player__name">{{ $invite->invited->displayName() }}</span>
                            <span class="mgt-col--status">{{ $invite->status() }}</span>
                            <div class="mgt-col--actions">
                                @if($invite->status == 1 && $competition->canManage('invite'))
                                    <button type="button" class="mgt-text-btn mgt-text-btn--danger" data-id="{{ $invite->id }}" data-action="cancel-invite" onclick="actions(this)">لغو دعوتنامه</button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

@endunless
